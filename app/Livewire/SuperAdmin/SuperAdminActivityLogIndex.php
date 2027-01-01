<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Store;
use App\Models\SuperAdminActivityLog;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class SuperAdminActivityLogIndex extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $actionFilter = '';

    public string $storeFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingActionFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStoreFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->actionFilter = '';
        $this->storeFilter = '';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function render()
    {
        $query = SuperAdminActivityLog::with(['actor', 'store'])->latest();

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('description', 'like', "%{$needle}%")
                    ->orWhere('reason', 'like', "%{$needle}%")
                    ->orWhereHas('actor', fn ($aq) => $aq->where('name', 'like', "%{$needle}%")->orWhere('email', 'like', "%{$needle}%"))
                    ->orWhereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$needle}%"));
            });
        }

        if ($this->actionFilter !== '') {
            $query->where('action', $this->actionFilter);
        }

        if ($this->storeFilter !== '') {
            $query->where('store_id', $this->storeFilter);
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        $logs = $query->paginate(25);
        $stores = Store::withoutGlobalScopes()->commercial()->orderBy('name')->get(['id', 'name']);

        return view('livewire.super-admin.super-admin-activity-log-index', [
            'logs' => $logs,
            'stores' => $stores,
        ])->layoutData([
            'title' => 'Log Aktivitas Superadmin',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Log Aktivitas'],
            ],
        ]);
    }
}
