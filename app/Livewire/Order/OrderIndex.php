<?php

namespace App\Livewire\Order;

use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Services\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Daftar Order Servis', 'breadcrumbs' => [['label' => 'Order Servis']]])]
class OrderIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public string $technicianFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingTechnicianFilter(): void
    {
        $this->resetPage();
    }

    public function render(TenantContext $tenantContext)
    {
        $isTechnician = $tenantContext->isTechnician();
        $userId = auth()->id();

        $technicians = $isTechnician
            ? collect()
            : TechnicianProfile::with('user')->get();

        $baseScope = fn () => ServiceOrder::when($isTechnician, fn ($query) => $query->where('technician_id', $userId));

        $orders = $baseScope()->with(['customer', 'device', 'technician'])
            ->when($this->search, function ($query) {
                $search = trim($this->search);
                $query->where(function ($q) use ($search) {
                    $q->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($cq) use ($search) {
                            $cq->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        })
                        ->orWhereHas('device', function ($dq) use ($search) {
                            $dq->where('brand', 'like', "%{$search}%")
                                ->orWhere('model', 'like', "%{$search}%")
                                ->orWhere('imei', 'like', "%{$search}%");
                        });
                });
            })
            ->when($this->statusFilter, fn ($query) => $query->where('status', $this->statusFilter))
            ->when(! $isTechnician && $this->technicianFilter, fn ($q) => $q->where('technician_id', $this->technicianFilter))
            ->latest()
            ->paginate(12);

        $now = now();
        $thisMonthCount = $baseScope()->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])->count();
        $lastMonth = $now->copy()->subMonthNoOverflow();
        $lastMonthCount = $baseScope()->whereBetween('created_at', [$lastMonth->copy()->startOfMonth(), $lastMonth->copy()->endOfMonth()])->count();
        $monthGrowth = $lastMonthCount > 0
            ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100, 1)
            : ($thisMonthCount > 0 ? 100 : 0);

        $todayStart = today()->startOfDay();
        $todayEnd = today()->endOfDay();
        $yesterdayStart = today()->subDay()->startOfDay();
        $yesterdayEnd = today()->subDay()->endOfDay();

        $completedToday = $baseScope()->where('status', 'completed')->whereBetween('completed_at', [$todayStart, $todayEnd])->count();
        $completedYesterday = $baseScope()->where('status', 'completed')->whereBetween('completed_at', [$yesterdayStart, $yesterdayEnd])->count();
        $completedGrowth = $completedYesterday > 0
            ? round((($completedToday - $completedYesterday) / $completedYesterday) * 100, 1)
            : ($completedToday > 0 ? 100 : 0);

        $stats = [
            'total_active' => $baseScope()->whereIn('status', ['received', 'diagnosing', 'waiting_approval', 'in_progress', 'waiting_parts', 'testing', 'pending'])->count(),
            'waiting_pickup' => $baseScope()->where('status', 'ready_for_pickup')->count(),
            'completed_today' => $completedToday,
            'completed_growth' => $completedGrowth,
            'total_month' => $thisMonthCount,
            'month_growth' => $monthGrowth,
        ];

        return view('livewire.order.order-index', [
            'orders' => $orders,
            'technicians' => $technicians,
            'stats' => $stats,
            'isTechnician' => $isTechnician,
        ]);
    }
}
