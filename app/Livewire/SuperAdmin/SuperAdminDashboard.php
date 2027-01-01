<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\Store;
use App\Models\SuperAdminActivityLog;
use App\Services\SuperAdminService;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class SuperAdminDashboard extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $planFilter = '';

    public string $statusFilter = '';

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

    public function reviewStatusChange(string $storeId): void
    {
        $this->redirectRoute('superadmin.stores', ['statusStore' => $storeId]);
    }

    public function render(SuperAdminService $adminService)
    {
        $overview = $adminService->getPlatformOverview();

        $query = Store::withoutGlobalScopes()
            ->commercial()
            ->with(['owner']);

        if (! empty($this->search)) {
            $query->where(function ($q) {
                $q->where('name', 'like', "%{$this->search}%")
                    ->orWhere('slug', 'like', "%{$this->search}%")
                    ->orWhereHas('owner', function ($oq) {
                        $oq->where('name', 'like', "%{$this->search}%")
                            ->orWhere('email', 'like', "%{$this->search}%");
                    });
            });
        }

        if (! empty($this->planFilter)) {
            $query->where('plan', $this->planFilter);
        }

        if (! empty($this->statusFilter)) {
            $query->where('status', $this->statusFilter);
        }

        $tenants = $query->latest()->paginate(15);
        $plans = Plan::all();

        $expiringStores = Store::withoutGlobalScopes()
            ->commercial()
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereBetween('subscription_ends_at', [now(), now()->addDays(7)])
                    ->orWhereBetween('trial_ends_at', [now(), now()->addDays(7)]);
            })
            ->with('owner')
            ->orderBy('subscription_ends_at')
            ->limit(5)
            ->get();

        $recentLogs = SuperAdminActivityLog::with(['actor', 'store'])
            ->latest()
            ->limit(6)
            ->get();

        return view('livewire.super-admin.super-admin-dashboard', [
            'overview' => $overview,
            'tenants' => $tenants,
            'plans' => $plans,
            'expiringStores' => $expiringStores,
            'recentLogs' => $recentLogs,
        ])->layoutData([
            'title' => 'Super Admin Platform Control',
            'breadcrumbs' => [
                ['label' => 'Super Admin Platform'],
            ],
        ]);
    }
}
