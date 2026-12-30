<?php

namespace App\Console\Commands;

use App\Models\CashTransaction;
use App\Models\ServiceOrder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:check-balances {store : ID toko}')]
#[Description('Periksa saldo order dan mutasi kas tanpa mengubah data')]
class CheckOrderBalances extends Command
{
    public function handle(): int
    {
        $storeId = (string) $this->argument('store');
        $issues = 0;
        $orders = ServiceOrder::where('store_id', $storeId)->with('payments');
        foreach ($orders->lazyById(200)->chunk(200) as $batch) {
            $payments = $batch->flatMap->payments;
            $ledger = CashTransaction::where('store_id', $storeId)
                ->whereIn('reference_type', ['payment', 'payment_void', 'service_orders'])
                ->whereIn('reference_id', $batch->pluck('id')->merge($payments->pluck('id'))->all())
                ->get()->groupBy('reference_id');

            foreach ($batch as $order) {
                $active = $order->payments->where('status', 'success');
                $paid = round((float) $active->sum('amount'), 2);
                $status = $order->payment_status;
                $order->syncPaymentStatus();
                $mismatch = $paid !== (float) $order->paid_amount || $status !== $order->payment_status;
                $deposits = $order->payments->where('type', 'dp');
                $legacy = $ledger->get($order->id, collect())->where('reference_type', 'service_orders');
                foreach ($order->payments as $payment) {
                    $entries = $ledger->get($payment->id, collect());
                    $income = $entries->where('reference_type', 'payment')->where('type', 'in');
                    if ($payment->type === 'dp' && $income->isEmpty() && $deposits->count() === 1) {
                        $income = $legacy->where('type', 'in');
                        $legacy = collect();
                    }
                    $refunds = $entries->where('reference_type', 'payment_void')->where('type', 'out');
                    if ($income->count() !== 1 || (float) $income->first()->amount !== (float) $payment->amount
                        || $refunds->count() !== (int) ($payment->status === 'void')
                        || ($refunds->isNotEmpty() && (float) $refunds->first()->amount !== (float) $payment->amount)) {
                        $mismatch = true;
                    }
                }
                if ($mismatch || $legacy->isNotEmpty()) {
                    $issues++;
                    $this->warn("{$order->order_number} | saldo {$order->paid_amount} | pembayaran aktif {$paid} | periksa status dan buku kas");
                }
            }
        }
        $this->info("Order perlu diperiksa: {$issues}");

        return $issues > 0 ? self::FAILURE : self::SUCCESS;
    }
}
