<?php

namespace App\Livewire\Subscription;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\MidtransReconciliation;
use App\Services\MidtransService;
use App\Services\SubscriptionService;
use App\Services\TenantContext;
use Exception;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class SubscriptionManager extends Component
{
    public string $billingCycle = 'monthly'; // 'monthly', 'yearly'

    public bool $showCheckoutModal = false;

    public ?Plan $selectedPlanForCheckout = null;

    public ?SubscriptionPayment $activeInvoice = null;

    public string $promoCode = '';

    public function selectPlan(string $planId): void
    {
        $this->resetValidation();
        $this->selectedPlanForCheckout = Plan::active()->where('slug', '!=', 'free')->findOrFail($planId);
        $this->activeInvoice = null;
        $this->promoCode = '';
        $this->showCheckoutModal = true;
    }

    public function generateInvoice(TenantContext $tenantContext, SubscriptionService $subscriptionService): void
    {
        abort_unless($tenantContext->isOwner() && $tenantContext->getStore()?->status === 'active', 403);

        if (! $this->selectedPlanForCheckout) {
            return;
        }

        if (! app(MidtransService::class)->isConfigured()) {
            $this->addError('checkout', 'Pembayaran Midtrans belum tersedia.');

            return;
        }

        try {
            $store = $tenantContext->getStore();
            $this->activeInvoice = $subscriptionService->createInvoice(
                $store,
                $this->selectedPlanForCheckout,
                $this->billingCycle,
                $this->promoCode ?: null,
            );

            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Invoice Dibuat',
                'message' => "Invoice #{$this->activeInvoice->invoice_number} berhasil diterbitkan. Silakan lakukan pembayaran.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Menerbitkan Invoice',
                'message' => get_class($e) === Exception::class || $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Gagal menerbitkan invoice.',
            ]);
        }
    }

    public function payWithMidtrans(MidtransService $midtransService, TenantContext $tenantContext, ?string $invoiceId = null): void
    {
        $invoiceId ??= $this->activeInvoice?->id;
        if (! $invoiceId) {
            return;
        }

        abort_unless($tenantContext->isOwner() && $tenantContext->getStore()?->status === 'active', 403);
        $invoice = SubscriptionPayment::where('store_id', $tenantContext->getStoreId())->where('status', 'pending')->findOrFail($invoiceId);
        try {
            $result = $midtransService->createSnapTransaction($invoice);
            $this->dispatch('open-midtrans-snap', token: $result['token'], invoiceId: $invoice->id);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Membuka Midtrans',
                'message' => 'Midtrans belum tersedia. Silakan cek kembali nanti.',
            ]);
        }
    }

    public function syncMidtransStatus(
        MidtransReconciliation $reconciliation,
        TenantContext $tenantContext,
        ?string $invoiceId = null
    ): void {
        abort_unless($tenantContext->isOwner() && $tenantContext->getStore()?->status === 'active', 403);

        $invoiceId ??= $this->activeInvoice?->id;
        if (! $invoiceId) {
            return;
        }

        $invoice = SubscriptionPayment::where('store_id', $tenantContext->getStoreId())
            ->where('gateway_name', 'midtrans')
            ->find($invoiceId);

        if (! $invoice) {
            return;
        }

        try {
            $mappedStatus = $invoice->status === 'pending'
                ? $reconciliation->sync($invoice, 'owner')
                : ($invoice->payment_review ? 'review' : $invoice->status);
            if (! $mappedStatus || $mappedStatus === 'pending' || $mappedStatus === 'review') {
                $this->dispatch('toast', [
                    'type' => 'info',
                    'title' => 'Konfirmasi Pembayaran',
                    'message' => $mappedStatus === 'review'
                        ? 'Transaksi perlu ditinjau admin. Jangan lakukan pembayaran ulang.'
                        : 'Pembayaran belum terkonfirmasi. Cek kembali beberapa saat lagi.',
                ]);

                return;
            }

            $tenantContext->getStore()?->refresh();
            $this->showCheckoutModal = false;
            $this->activeInvoice = null;

            $this->dispatch('toast', [
                'type' => $mappedStatus === 'paid' ? 'success' : 'warning',
                'title' => $mappedStatus === 'paid' ? 'Paket Berhasil Diaktifkan' : 'Status Invoice Diperbarui',
                'message' => $mappedStatus === 'paid'
                    ? "Pembayaran invoice #{$invoice->invoice_number} terkonfirmasi. Paket toko Anda kini aktif."
                    : "Status invoice #{$invoice->invoice_number} kini: {$mappedStatus}.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Mengecek Status',
                'message' => 'Midtrans belum tersedia. Silakan cek kembali nanti.',
            ]);
        }
    }

    public function render(TenantContext $tenantContext)
    {
        $store = $tenantContext->getStore();
        $plans = Plan::active()->orderBy('sort_order')->orderBy('price_monthly')->get();

        $currentSubscription = Subscription::where('store_id', $store->id)
            ->latest('id')
            ->first();

        $invoices = SubscriptionPayment::where('store_id', $store->id)
            ->with('plan')
            ->latest()
            ->get();

        return view('livewire.subscription.subscription-manager', [
            'store' => $store,
            'plans' => $plans,
            'currentSubscription' => $currentSubscription,
            'freePlan' => $store->usesFreePlan(),
            'invoices' => $invoices,
        ])->layoutData([
            'title' => 'Paket Langganan SaaS',
            'breadcrumbs' => [
                ['label' => 'Paket & Langganan'],
            ],
        ]);
    }
}
