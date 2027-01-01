<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class SubscriptionConsole extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $planFilter = '';

    public string $stateFilter = ''; // trial, active, grace_period, expired, suspended

    // Modal state
    public bool $showActionModal = false;

    public string $actionType = 'activate'; // activate, change_plan, extend, cancel

    public ?string $targetStoreId = null;

    public string $selectedPlanId = '';

    public string $billingCycle = 'monthly';

    public string $extendTarget = 'subscription'; // subscription | trial

    public int $extendDays = 14;

    public string $actionReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPlanFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStateFilter(): void
    {
        $this->resetPage();
    }

    public function openActionModal(string $storeId, string $type): void
    {
        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($storeId);
        $currentPlan = Plan::where('slug', $store->plan)->first();

        $this->targetStoreId = $store->id;
        $this->actionType = $type;
        $this->selectedPlanId = $currentPlan?->id ?? (Plan::active()->first()?->id ?? '');
        $this->billingCycle = 'monthly';
        $this->extendTarget = $store->subscription_ends_at ? 'subscription' : 'trial';
        $this->extendDays = 14;
        $this->actionReason = '';
        $this->resetValidation();
        $this->showActionModal = true;
    }

    public function closeActionModal(): void
    {
        $this->showActionModal = false;
        $this->targetStoreId = null;
        $this->actionReason = '';
        $this->resetValidation();
    }

    public function executeAction(SubscriptionService $subscriptionService): void
    {
        if (! $this->targetStoreId) {
            return;
        }

        $store = Store::withoutGlobalScopes()->commercial()->findOrFail($this->targetStoreId);
        $actor = Auth::user();

        try {
            if ($this->actionType === 'activate') {
                $this->validate([
                    'selectedPlanId' => ['required', 'exists:plans,id'],
                    'billingCycle' => ['required', 'in:monthly,yearly'],
                    'actionReason' => ['nullable', 'string', 'max:500'],
                ]);

                $plan = Plan::findOrFail($this->selectedPlanId);
                $subscriptionService->activateOrRenewManually(
                    store: $store,
                    plan: $plan,
                    billingCycle: $this->billingCycle,
                    reason: $this->actionReason ?: 'Aktivasi/perpanjangan manual oleh Super Admin',
                    actor: $actor,
                );
                $message = "Langganan '{$store->name}' berhasil diaktifkan ke paket {$plan->name}.";
            } elseif ($this->actionType === 'change_plan') {
                $this->validate([
                    'selectedPlanId' => ['required', 'exists:plans,id'],
                    'actionReason' => ['nullable', 'string', 'max:500'],
                ]);

                $plan = Plan::findOrFail($this->selectedPlanId);
                $subscriptionService->changePlan(
                    store: $store,
                    newPlan: $plan,
                    reason: $this->actionReason ?: 'Perubahan paket oleh Super Admin',
                    actor: $actor,
                );
                $message = "Paket toko '{$store->name}' berhasil diubah ke {$plan->name}.";
            } elseif ($this->actionType === 'extend') {
                $this->validate([
                    'extendTarget' => ['required', 'in:subscription,trial'],
                    'extendDays' => ['required', 'integer', 'min:1', 'max:365'],
                    'actionReason' => ['nullable', 'string', 'max:500'],
                ]);

                $subscriptionService->extendActivePeriod(
                    store: $store,
                    days: $this->extendDays,
                    target: $this->extendTarget,
                    reason: $this->actionReason ?: "Tambahan {$this->extendDays} hari oleh Super Admin",
                    actor: $actor,
                );
                $message = "Masa {$this->extendTarget} toko '{$store->name}' ditambah {$this->extendDays} hari.";
            } else {
                $this->validate([
                    'actionReason' => ['required', 'string', 'min:5', 'max:500'],
                ], [
                    'actionReason.required' => 'Alasan pembatalan wajib diisi.',
                    'actionReason.min' => 'Alasan minimal 5 karakter.',
                ]);

                $subscriptionService->cancelSubscription(
                    store: $store,
                    reason: $this->actionReason,
                    actor: $actor,
                );
                $message = "Langganan aktif toko '{$store->name}' telah dibatalkan.";
            }

            $this->closeActionModal();
            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => $message,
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
        $query = Store::withoutGlobalScopes()
            ->commercial()
            ->with(['owner']);

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('name', 'like', "%{$needle}%")
                    ->orWhere('slug', 'like', "%{$needle}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('name', 'like', "%{$needle}%")->orWhere('email', 'like', "%{$needle}%"));
            });
        }

        if ($this->planFilter !== '') {
            $query->where('plan', $this->planFilter);
        }

        if ($this->stateFilter === 'suspended') {
            $query->where('status', 'suspended');
        } elseif ($this->stateFilter === 'active') {
            $query->where('status', 'active')->where('subscription_ends_at', '>', now());
        } elseif ($this->stateFilter === 'trial') {
            $query->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '<=', now()))
                ->where('trial_ends_at', '>', now());
        } elseif ($this->stateFilter === 'expired') {
            $graceCutoff = now()->subDays((int) PlatformSetting::getValue('grace_period_days', config('semapon.grace_period_days', 3)));
            $query->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '<=', $graceCutoff))
                ->where(fn ($q) => $q->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', $graceCutoff))
                ->where(fn ($q) => $q->whereNotNull('subscription_ends_at')->orWhereNotNull('trial_ends_at'));
        }

        $stores = $query->latest()->paginate(15);

        $storeIds = $stores->pluck('id')->all();
        $latestSubscriptions = ! empty($storeIds)
            ? Subscription::withoutGlobalScopes()
                ->whereIn('store_id', $storeIds)
                ->with('plan')
                ->latest('id')
                ->get()
                ->unique('store_id')
                ->keyBy('store_id')
            : collect();

        $plans = Plan::orderBy('sort_order')->orderBy('price_monthly')->get();
        $targetStore = $this->targetStoreId ? Store::withoutGlobalScopes()->commercial()->find($this->targetStoreId) : null;

        return view('livewire.super-admin.subscription-console', [
            'stores' => $stores,
            'latestSubscriptions' => $latestSubscriptions,
            'plans' => $plans,
            'targetStore' => $targetStore,
        ])->layoutData([
            'title' => 'Langganan Toko',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Langganan'],
            ],
        ]);
    }
}
