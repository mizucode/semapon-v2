<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\ServiceOrder;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FinanceService
{
    public const PAYMENT_METHODS = [
        'cash' => [
            'label' => 'Tunai (Cash)',
            'short' => 'Tunai',
            'description' => 'Pembayaran uang tunai langsung di kasir',
        ],
        'qris' => [
            'label' => 'QRIS',
            'short' => 'QRIS',
            'description' => 'Scan QRIS semua m-banking & e-wallet',
        ],
        'transfer' => [
            'label' => 'Transfer Bank',
            'short' => 'Transfer',
            'description' => 'BCA, BRI, BNI, Mandiri, atau bank lainnya',
        ],
        'debit' => [
            'label' => 'Kartu Debit (EDC)',
            'short' => 'Debit',
            'description' => 'Gesek / tap kartu debit via mesin EDC',
        ],
        'credit' => [
            'label' => 'Kartu Kredit (EDC)',
            'short' => 'Kredit',
            'description' => 'Pembayaran kartu kredit via mesin EDC',
        ],
        'va' => [
            'label' => 'Virtual Account',
            'short' => 'VA',
            'description' => 'Pembayaran melalui nomor Virtual Account',
        ],
        'gopay' => [
            'label' => 'GoPay',
            'short' => 'GoPay',
            'description' => 'Transfer langsung ke akun GoPay toko',
        ],
        'ovo' => [
            'label' => 'OVO',
            'short' => 'OVO',
            'description' => 'Transfer langsung ke akun OVO toko',
        ],
        'dana' => [
            'label' => 'DANA',
            'short' => 'DANA',
            'description' => 'Transfer langsung ke akun DANA toko',
        ],
        'shopeepay' => [
            'label' => 'ShopeePay',
            'short' => 'ShopeePay',
            'description' => 'Transfer langsung ke akun ShopeePay toko',
        ],
        'linkaja' => [
            'label' => 'LinkAja',
            'short' => 'LinkAja',
            'description' => 'Transfer langsung ke akun LinkAja toko',
        ],
        'other' => [
            'label' => 'Lainnya',
            'short' => 'Lainnya',
            'description' => 'Metode pembayaran lain (tulis detail di catatan)',
        ],
    ];

    /**
     * Record payment for a service order with atomic cash ledger entry.
     */
    public function recordOrderPayment(
        ServiceOrder $order,
        float $amount,
        string $method = 'cash',
        ?string $userId = null,
        ?string $refNumber = null,
        ?string $notes = null,
        ?string $proofPath = null,
        bool $initialDeposit = false
    ): Payment {
        if (! isset(self::PAYMENT_METHODS[$method])) {
            throw new \DomainException('Metode pembayaran tidak valid.');
        }
        $amount = round($amount, 2);
        if (! is_finite($amount) || $amount <= 0) {
            throw new \DomainException('Nominal pembayaran harus lebih dari 0.');
        }

        return DB::transaction(function () use ($order, $amount, $method, $userId, $refNumber, $notes, $proofPath, $initialDeposit) {
            $order = $order->lockedForUpdate();
            if ($order->status === 'cancelled') {
                throw new \DomainException('Tidak dapat menerima pembayaran untuk order yang dibatalkan.');
            }

            $paymentType = 'installment';
            $newPaidTotal = round((float) $order->paid_amount + $amount, 2);

            if ($order->paid_amount == 0 && $newPaidTotal >= (float) $order->total_cost && $order->total_cost > 0) {
                $paymentType = 'full_payment';
            } elseif ($order->paid_amount == 0) {
                $paymentType = 'dp';
            } elseif ($order->total_cost > 0 && $newPaidTotal >= (float) $order->total_cost) {
                $paymentType = 'final_payment';
            }

            $payment = Payment::create([
                'store_id' => $order->store_id,
                'service_order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'user_id' => $userId,
                'amount' => $amount,
                'type' => $initialDeposit ? 'dp' : $paymentType,
                'payment_method' => $method,
                'reference_number' => $refNumber,
                'proof_path' => $proofPath,
                'status' => 'success',
                'notes' => $notes ?: "Pembayaran Order #{$order->order_number}",
            ]);

            // Update order paid amount and payment status
            $order->paid_amount = $newPaidTotal;
            $order->syncPaymentStatus();
            $order->save();

            // Record cash in
            CashTransaction::create([
                'store_id' => $order->store_id,
                'user_id' => $userId,
                'type' => 'in',
                'amount' => $amount,
                'category' => 'service_income',
                'reference_type' => 'payment',
                'reference_id' => $payment->id,
                'description' => "Penerimaan servis #{$order->order_number} ({$method})",
            ]);

            return $payment;
        });
    }

    /**
     * Update an existing successful order payment and sync order balance + cash ledger.
     */
    public function updateOrderPayment(
        Payment $payment,
        float $amount,
        string $method = 'cash',
        ?string $notes = null,
        ?string $proofPath = null,
        bool $removeProof = false
    ): Payment {
        if (! isset(self::PAYMENT_METHODS[$method])) {
            throw new \DomainException('Metode pembayaran tidak valid.');
        }
        $amount = round($amount, 2);
        if (! is_finite($amount) || $amount <= 0) {
            throw new \DomainException('Nominal pembayaran harus lebih dari 0.');
        }

        if ($payment->status !== 'success') {
            throw new \DomainException('Pembayaran yang sudah dibatalkan tidak dapat diubah.');
        }

        return DB::transaction(function () use ($payment, $amount, $method, $notes, $proofPath, $removeProof) {
            [$order, $payment] = $this->lockActivePayment($payment);
            $ledger = $this->paymentLedger($order, $payment);
            $diff = $amount - (float) $payment->amount;
            $newProofPath = $payment->proof_path;
            if ($removeProof) {
                $newProofPath = null;
            }
            if ($proofPath !== null) {
                $newProofPath = $proofPath;
            }

            $payment->update([
                'amount' => $amount,
                'payment_method' => $method,
                'proof_path' => $newProofPath,
                'notes' => $notes ?: "Pembayaran Order #{$order->order_number}",
            ]);

            $this->adjustBalance($order, $payment, $diff, $amount);
            $ledger->update([
                'amount' => $amount,
                'description' => "Penerimaan servis #{$order->order_number} ({$method})",
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Void / cancel a payment record and adjust the order balance.
     */
    public function voidPayment(Payment $payment, ?string $userId = null, ?string $reason = null): void
    {
        if ($payment->status !== 'success') {
            throw new \DomainException('Pembayaran ini sudah tidak aktif / sudah dibatalkan.');
        }

        DB::transaction(function () use ($payment, $userId, $reason) {
            [$order, $payment] = $this->lockActivePayment($payment);
            $this->paymentLedger($order, $payment);
            $payment->update([
                'status' => 'void',
                'notes' => ($payment->notes ? $payment->notes.' | ' : '')."Void: {$reason}",
            ]);

            $this->adjustBalance($order, $payment, -(float) $payment->amount, 0);

            // Record cash ledger reversal
            CashTransaction::create([
                'store_id' => $payment->store_id,
                'user_id' => $userId,
                'type' => 'out',
                'amount' => (float) $payment->amount,
                'category' => 'refund',
                'reference_type' => 'payment_void',
                'reference_id' => $payment->id,
                'description' => "Pembatalan pembayaran #{$payment->payment_number} ({$reason})",
            ]);
        });
    }

    /** @return array{ServiceOrder, Payment} */
    private function lockActivePayment(Payment $payment): array
    {
        $order = ServiceOrder::where('store_id', $payment->store_id)->lockForUpdate()->findOrFail($payment->service_order_id);
        $payment = $order->payments()->lockForUpdate()->findOrFail($payment->id);
        if ($payment->status !== 'success') {
            throw new \DomainException('Pembayaran ini sudah tidak aktif / sudah dibatalkan.');
        }

        return [$order, $payment];
    }

    private function paymentLedger(ServiceOrder $order, Payment $payment): CashTransaction
    {
        $entries = CashTransaction::where('store_id', $order->store_id)
            ->where('type', 'in')->where('category', 'service_income')->lockForUpdate();
        $matches = (clone $entries)->where('reference_type', 'payment')->where('reference_id', $payment->id)->get();
        if ($matches->isEmpty() && $payment->type === 'dp'
            && $order->payments()->where('type', 'dp')->lockForUpdate()->pluck('id')->count() === 1) {
            $matches = $entries->where('reference_type', 'service_orders')->where('reference_id', $order->id)->get();
        }

        if ($matches->count() !== 1 || (float) $matches->first()->amount !== (float) $payment->amount) {
            throw new \DomainException('Catatan kas tidak cocok. Periksa rekonsiliasi pembayaran terlebih dahulu.');
        }

        $ledger = $matches->first();
        if ($ledger->reference_type === 'service_orders') {
            $ledger->update(['reference_type' => 'payment', 'reference_id' => $payment->id]);
        }

        return $ledger;
    }

    private function adjustBalance(ServiceOrder $order, Payment $payment, float $difference, float $deposit): void
    {
        $balance = round((float) $order->paid_amount + $difference, 2);
        if ($balance < 0) {
            throw new \DomainException('Saldo order tidak sesuai. Periksa riwayat pembayaran.');
        }
        $order->paid_amount = $balance;
        if ($payment->type === 'dp' && (float) $order->down_payment > 0) {
            $order->down_payment = $deposit;
        }
        $order->syncPaymentStatus();
        $order->save();
    }

    /**
     * Record operational expense with automatic cash ledger deduction.
     */
    public function recordExpense(
        Store $store,
        float $amount,
        ?string $categoryId = null,
        string $method = 'cash',
        ?string $userId = null,
        ?string $notes = null
    ): Expense {
        $amount = round($amount, 2);
        if (! is_finite($amount) || $amount <= 0 || $amount > 999999999999) {
            throw new \DomainException('Nominal pengeluaran harus lebih dari 0.');
        }

        return DB::transaction(function () use ($store, $amount, $categoryId, $method, $userId, $notes) {
            if (! in_array($method, ['cash', 'transfer'], true)
                || ($categoryId !== null && ! ExpenseCategory::where('store_id', $store->id)->whereKey($categoryId)->lockForUpdate()->first())) {
                throw new \DomainException('Kategori atau metode pengeluaran tidak valid.');
            }

            $expense = Expense::create([
                'store_id' => $store->id,
                'category_id' => $categoryId,
                'user_id' => $userId,
                'expense_date' => now()->toDateString(),
                'amount' => $amount,
                'payment_method' => $method,
                'notes' => $notes,
            ]);

            CashTransaction::create([
                'store_id' => $store->id,
                'user_id' => $userId,
                'type' => 'out',
                'amount' => $amount,
                'category' => 'expense',
                'reference_type' => 'expense',
                'reference_id' => $expense->id,
                'description' => 'Pengeluaran operasional: '.($notes ?: 'Biaya toko'),
            ]);

            return $expense;
        });
    }

    /**
     * Get real-time financial overview and dashboard analytics.
     */
    public function getFinancialSummary(Store $store, ?string $startDate = null, ?string $endDate = null): array
    {
        $cash = CashTransaction::where('store_id', $store->id);
        $start = $startDate ? Carbon::parse($startDate) : null;
        $end = $endDate ? Carbon::parse($endDate) : null;
        if ($start && $end && $start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        if ($start) {
            $cash->where('created_at', '>=', $start->startOfDay());
        }
        if ($end) {
            $cash->where('created_at', '<=', $end->endOfDay());
        }

        $totals = $cash->selectRaw("SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END) AS income,
            SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END) AS expenses")->first();
        $totalCashIn = round((float) $totals->income, 2);
        $totalCashOut = round((float) $totals->expenses, 2);
        $cashBalance = round($totalCashIn - $totalCashOut, 2);
        $totalReceivables = (float) ServiceOrder::where('store_id', $store->id)
            ->whereNotIn('status', ['cancelled', 'unrepairable'])
            ->whereColumn('total_cost', '>', 'paid_amount')
            ->sum(DB::raw('total_cost - paid_amount'));

        return [
            'total_income' => $totalCashIn,
            'total_expense' => $totalCashOut,
            'net_profit' => $cashBalance,
            'total_receivables' => round($totalReceivables, 2),
        ];
    }
}
