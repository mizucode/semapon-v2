<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\SubscriptionPayment;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class StoreManager extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $planFilter = '';

    public string $statusFilter = '';

    #[Locked]
    public ?string $selectedStoreId = null;

    public bool $showDetailModal = false;

    public string $internalNotes = '';

    public bool $showStatusModal = false;

    #[Locked]
    public ?string $statusTargetStoreId = null;

    public string $statusAction = 'suspend'; // suspend | reactivate

    public string $statusReason = '';

    public function mount(): void
    {
        if ($id = request()->query('statusStore')) {
            abort_unless(is_string($id), 404);
            $store = Store::withoutGlobalScopes()->commercial()->findOrFail($id);
            $this->openStatusModal($store->id, $store->status === 'suspended' ? 'reactivate' : 'suspend');
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPlanFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function viewStore(string $storeId): void
    {
        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($storeId);
        $this->selectedStoreId = $store->id;
        $this->internalNotes = $store->internal_notes ?? '';
        $this->showDetailModal = true;
    }

    public function closeDetailModal(): void
    {
        $this->showDetailModal = false;
        $this->selectedStoreId = null;
        $this->internalNotes = '';
    }

    public function saveInternalNotes(SuperAdminService $adminService): void
    {
        if (! $this->selectedStoreId) {
            return;
        }

        $this->validate([
            'internalNotes' => 'nullable|string|max:2000',
        ]);

        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($this->selectedStoreId);
        $adminService->updateStoreInternalNotes($store, $this->internalNotes, Auth::user());

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Catatan Disimpan',
            'message' => "Catatan internal untuk '{$store->name}' berhasil diperbarui.",
        ]);
    }

    public function openStatusModal(string $storeId, string $action): void
    {
        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($storeId);
        $this->statusTargetStoreId = $store->id;
        $this->statusAction = $action === 'reactivate' ? 'reactivate' : 'suspend';
        $this->statusReason = '';
        $this->resetValidation();
        $this->showStatusModal = true;
    }

    public function closeStatusModal(): void
    {
        $this->showStatusModal = false;
        $this->statusTargetStoreId = null;
        $this->statusReason = '';
        $this->resetValidation();
    }

    public function confirmStatusChange(SuperAdminService $adminService): void
    {
        if (! $this->statusTargetStoreId) {
            return;
        }

        $rules = ['statusAction' => 'in:suspend,reactivate', 'statusReason' => 'required|string|min:5|max:500'];

        $this->validate($rules, [
            'statusReason.required' => 'Alasan tindakan wajib diisi.',
            'statusReason.min' => 'Alasan tindakan minimal 5 karakter.',
        ]);

        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($this->statusTargetStoreId);
        $actor = Auth::user();

        if ($this->statusAction === 'reactivate') {
            $adminService->reactivateStore($store, $this->statusReason, $actor);
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Toko Diaktifkan',
                'message' => "Toko '{$store->name}' berhasil diaktifkan kembali.",
            ]);
        } else {
            $adminService->suspendStore($store, $this->statusReason, $actor);
            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Toko Ditangguhkan',
                'message' => "Toko '{$store->name}' telah ditangguhkan.",
            ]);
        }

        $this->closeStatusModal();
    }

    public function render()
    {
        $query = Store::withoutGlobalScopes()
            ->commercial()
            ->with(['owner'])
            ->withCount(['memberships', 'technicians']);

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('name', 'like', "%{$needle}%")
                    ->orWhere('slug', 'like', "%{$needle}%")
                    ->orWhere('email', 'like', "%{$needle}%")
                    ->orWhereHas('owner', function ($oq) use ($needle) {
                        $oq->where('name', 'like', "%{$needle}%")
                            ->orWhere('email', 'like', "%{$needle}%");
                    });
            });
        }

        if ($this->planFilter !== '') {
            $query->where('plan', $this->planFilter);
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $stores = $query->latest()->paginate(15);
        $plans = Plan::all()->keyBy('slug');

        $selectedStore = null;
        $selectedStorePayments = collect();
        $selectedStoreOrdersCount = 0;

        if ($this->showDetailModal && $this->selectedStoreId) {
            $selectedStore = Store::withoutGlobalScopes()
                ->commercial()
                ->with(['owner', 'memberships.user'])
                ->withCount(['memberships', 'technicians'])
                ->find($this->selectedStoreId);

            if ($selectedStore) {
                $selectedStorePayments = SubscriptionPayment::where('store_id', $selectedStore->id)
                    ->with('plan')
                    ->latest()
                    ->limit(10)
                    ->get();

                $selectedStoreOrdersCount = ServiceOrder::withoutGlobalScopes()
                    ->where('store_id', $selectedStore->id)
                    ->count();
            }
        }

        $statusTargetStore = $this->statusTargetStoreId
            ? Store::withoutGlobalScopes()->commercial()->find($this->statusTargetStoreId)
            : null;

        return view('livewire.super-admin.store-manager', [
            'stores' => $stores,
            'plans' => $plans,
            'selectedStore' => $selectedStore,
            'selectedStorePayments' => $selectedStorePayments,
            'selectedStoreOrdersCount' => $selectedStoreOrdersCount,
            'statusTargetStore' => $statusTargetStore,
        ])->layoutData([
            'title' => 'Kelola Toko',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Kelola Toko'],
            ],
        ]);
    }
}
