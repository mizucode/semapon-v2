<?php

namespace App\Livewire\SuperAdmin;

use App\Models\SubscriptionPayment;
use App\Services\MidtransReconciliation;
use App\Services\SubscriptionService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class PaymentManager extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'pending';

    public bool $showRefundModal = false;

    public ?string $refundInvoiceId = null;

    public string $refundAmount = '0';

    public string $refundReason = '';

    public string $refundReference = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function syncPayment(string $invoiceId, MidtransReconciliation $reconciliation): void
    {
        $invoice = SubscriptionPayment::withoutGlobalScopes()->where('gateway_name', 'midtrans')->findOrFail($invoiceId);
        $result = $reconciliation->sync($invoice, 'admin');
        $this->dispatch('toast', [
            'type' => $result && $result !== 'review' ? 'success' : 'warning',
            'title' => 'Sinkronisasi Midtrans',
            'message' => match ($result) {
                null => 'Status belum tersedia. Silakan coba kembali.',
                'review' => 'Periksa transaksi di dasbor Midtrans.',
                default => "Status invoice {$invoice->invoice_number} kini {$result}.",
            },
        ]);
    }

    public function openRefundModal(string $invoiceId): void
    {
        $invoice = SubscriptionPayment::withoutGlobalScopes()->findOrFail($invoiceId);
        $this->refundInvoiceId = $invoice->id;
        $this->refundAmount = (string) (int) $invoice->amount;
        $this->refundReason = '';
        $this->refundReference = '';
        $this->resetValidation();
        $this->showRefundModal = true;
    }

    public function closeRefundModal(): void
    {
        $this->showRefundModal = false;
        $this->refundInvoiceId = null;
        $this->refundAmount = '0';
        $this->refundReason = '';
        $this->refundReference = '';
    }

    public function confirmRefund(SubscriptionService $subscriptionService): void
    {
        if (! $this->refundInvoiceId) {
            return;
        }

        $this->validate([
            'refundAmount' => ['required', 'numeric', 'gt:0'],
            'refundReason' => ['required', 'string', 'min:5', 'max:500'],
            'refundReference' => ['nullable', 'string', 'max:100'],
        ], [
            'refundReason.required' => 'Alasan refund wajib diisi.',
        ]);

        try {
            $invoice = SubscriptionPayment::withoutGlobalScopes()->findOrFail($this->refundInvoiceId);
            $subscriptionService->refundPayment(
                $invoice,
                (float) $this->refundAmount,
                $this->refundReason,
                $this->refundReference ?: null,
                Auth::user(),
            );

            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Refund Diproses',
                'message' => "Refund untuk invoice {$invoice->invoice_number} berhasil dicatat.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Refund',
                'message' => $e->getMessage(),
            ]);
        }

        $this->closeRefundModal();
    }

    public function render(SubscriptionService $subscriptionService)
    {
        $revenue = $subscriptionService->getMonthlyRevenueSummary();

        $query = SubscriptionPayment::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->with(['store', 'plan'])
            ->latest();

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('invoice_number', 'like', "%{$needle}%")
                    ->orWhereHas('store', fn ($sq) => $sq->withoutGlobalScopes()->where('name', 'like', "%{$needle}%"));
            });
        }

        if ($this->statusFilter === 'review') {
            $query->whereNotNull('payment_review');
        } elseif ($this->statusFilter !== '' && $this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        $payments = $query->paginate(15);

        return view('livewire.super-admin.payment-manager', [
            'revenue' => $revenue,
            'payments' => $payments,

        ])->layoutData([
            'title' => 'Pembayaran Midtrans & Penerimaan',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Pembayaran'],
            ],
        ]);
    }
}
