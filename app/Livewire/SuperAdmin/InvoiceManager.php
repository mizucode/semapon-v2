<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\Store;
use App\Models\SubscriptionPayment;
use App\Services\SubscriptionService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class InvoiceManager extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public bool $showCreateModal = false;

    public string $createStoreId = '';

    public string $createPlanId = '';

    public string $createBillingCycle = 'monthly';

    public bool $showDetailModal = false;

    #[Locked]
    public ?string $selectedInvoiceId = null;

    public bool $showCancelModal = false;

    public ?string $cancelInvoiceId = null;

    public string $cancelReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->createStoreId = Store::withoutGlobalScopes()->commercial()->orderBy('name')->first()?->id ?? '';
        $this->createPlanId = Plan::active()->orderBy('price_monthly')->first()?->id ?? '';
        $this->createBillingCycle = 'monthly';
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    public function createManualInvoice(SubscriptionService $subscriptionService): void
    {
        $this->validate([
            'createStoreId' => ['required', 'exists:stores,id'],
            'createPlanId' => ['required', 'exists:plans,id'],
            'createBillingCycle' => ['required', 'in:monthly,yearly'],
        ]);

        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($this->createStoreId);
        $plan = Plan::findOrFail($this->createPlanId);

        $invoice = $subscriptionService->createInvoice($store, $plan, $this->createBillingCycle);

        $this->closeCreateModal();
        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Invoice Diterbitkan',
            'message' => "Invoice {$invoice->invoice_number} berhasil dibuat untuk '{$store->name}'.",
        ]);
    }

    public function viewInvoice(string $invoiceId): void
    {
        $this->selectedInvoiceId = $invoiceId;
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedInvoiceId = null;
    }

    public function openCancelModal(string $invoiceId): void
    {
        $this->cancelInvoiceId = $invoiceId;
        $this->cancelReason = '';
        $this->resetValidation();
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
        $this->cancelInvoiceId = null;
        $this->cancelReason = '';
    }

    public function confirmCancel(SubscriptionService $subscriptionService): void
    {
        if (! $this->cancelInvoiceId) {
            return;
        }

        $this->validate([
            'cancelReason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'cancelReason.required' => 'Alasan pembatalan invoice wajib diisi.',
        ]);

        try {
            $invoice = SubscriptionPayment::withoutGlobalScopes()->findOrFail($this->cancelInvoiceId);
            $subscriptionService->cancelInvoice($invoice, $this->cancelReason, Auth::user());

            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Invoice Dibatalkan',
                'message' => "Invoice {$invoice->invoice_number} telah dibatalkan.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Membatalkan',
                'message' => $e->getMessage(),
            ]);
        }

        $this->closeCancelModal();
    }

    public function markExpired(string $invoiceId, SubscriptionService $subscriptionService): void
    {
        try {
            $invoice = SubscriptionPayment::withoutGlobalScopes()->findOrFail($invoiceId);
            $subscriptionService->expireInvoice($invoice, Auth::user());

            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Invoice Kedaluwarsa',
                'message' => "Invoice {$invoice->invoice_number} ditandai kedaluwarsa.",
            ]);
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Memproses',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        $query = SubscriptionPayment::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->with(['store', 'plan', 'verifiedBy'])
            ->latest();

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('invoice_number', 'like', "%{$needle}%")
                    ->orWhereHas('store', fn ($sq) => $sq->withoutGlobalScopes()->where('name', 'like', "%{$needle}%"));
            });
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $invoices = $query->paginate(15);
        $stores = Store::withoutGlobalScopes()->commercial()->orderBy('name')->get(['id', 'name']);
        $plans = Plan::active()->orderBy('price_monthly')->get();

        $selectedInvoice = $this->selectedInvoiceId
            ? SubscriptionPayment::withoutGlobalScopes()->with(['store.owner', 'plan', 'verifiedBy'])->find($this->selectedInvoiceId)
            : null;

        return view('livewire.super-admin.invoice-manager', [
            'invoices' => $invoices,
            'stores' => $stores,
            'plans' => $plans,
            'selectedInvoice' => $selectedInvoice,
        ])->layoutData([
            'title' => 'Kelola Invoice',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Invoice'],
            ],
        ]);
    }
}
