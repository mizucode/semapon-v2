<?php

namespace App\Livewire\Dashboard;

use App\Models\Product;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\StartsServiceOrders;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class TenantDashboard extends Component
{
    use StartsServiceOrders;

    public function render(): View
    {
        $context = app(TenantContext::class);
        $store = $context->getStore();
        $isTechnician = $context->isTechnician();
        $userId = auth()->id();
        $today = Carbon::today();

        $techProfile = $isTechnician
            ? TechnicianProfile::where('user_id', $userId)->first()
            : null;
        $hasCommission = $techProfile?->hasCommission() ?? false;

        $orderQuery = fn () => ServiceOrder::when($isTechnician, fn ($query) => $query->where('technician_id', $userId));

        $todayStart = $today->copy()->startOfDay();
        $todayEnd = $today->copy()->endOfDay();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

        $completedTodayScope = fn ($query) => $query->whereIn('status', ['completed', 'picked_up'])
            ->where(function ($q) use ($todayStart, $todayEnd) {
                $q->whereBetween('completed_at', [$todayStart, $todayEnd])
                    ->orWhere(function ($sub) use ($todayStart, $todayEnd) {
                        $sub->whereNull('completed_at')->whereBetween('updated_at', [$todayStart, $todayEnd]);
                    });
            });

        $completedMonthScope = fn ($query) => $query->whereIn('status', ['completed', 'picked_up'])
            ->where(function ($q) use ($monthStart, $monthEnd) {
                $q->whereBetween('completed_at', [$monthStart, $monthEnd])
                    ->orWhere(function ($sub) use ($monthStart, $monthEnd) {
                        $sub->whereNull('completed_at')->whereBetween('updated_at', [$monthStart, $monthEnd]);
                    });
            });

        $activeOrdersCount = $orderQuery()->whereIn('status', [
            'received', 'diagnosing', 'waiting_approval', 'in_progress', 'waiting_parts', 'testing', 'pending',
        ])->count();

        $waitingActionCount = $isTechnician
            ? $orderQuery()->whereIn('status', ['received', 'diagnosing', 'waiting_approval', 'waiting_parts'])->count()
            : 0;

        $readyOrdersCount = $orderQuery()->where('status', 'ready_for_pickup')->count();

        $completedTodayCount = $completedTodayScope($orderQuery())->count();

        $completedMonthCount = $isTechnician
            ? $completedMonthScope($orderQuery())->count()
            : 0;

        // Owner & Admin: pendapatan dihitung dari order servis yang sudah selesai hari ini
        $revenueToday = $isTechnician
            ? 0.0
            : (float) $completedTodayScope(ServiceOrder::query())->sum('total_cost');

        // Teknisi Komisi: komisi dihitung dari order servis miliknya yang sudah selesai (Teknisi Karyawan = tanpa pendapatan)
        $commissionToday = 0.0;
        $commissionMonth = 0.0;
        if ($isTechnician && $hasCommission && $techProfile) {
            $orders = $completedMonthScope($orderQuery())
                ->select(['id', 'total_cost', 'completed_at', 'updated_at', 'commission_amount'])
                ->withSum('parts as parts_cost', DB::raw('cost_price * quantity'))
                ->lazyById(500);
            foreach ($orders as $order) {
                $commission = $techProfile->calculateOrderCommission($order);
                $commissionMonth += $commission;
                if (($order->completed_at ?? $order->updated_at)->isSameDay($today)) {
                    $commissionToday += $commission;
                }
            }
            $commissionMonth = round($commissionMonth, 2);
            $commissionToday = round($commissionToday, 2);
        }

        $lowStockCount = $isTechnician
            ? 0
            : Product::where('is_active', true)
                ->whereColumn('stock', '<=', 'min_stock')
                ->count();

        $overdueOrdersCount = $orderQuery()->whereNotIn('status', ['completed', 'picked_up', 'cancelled', 'unrepairable'])
            ->whereNotNull('estimated_completion_at')
            ->where('estimated_completion_at', '<', now())
            ->count();

        $recentOrders = $orderQuery()->with(['customer', 'device', 'technician'])
            ->latest()
            ->take($isTechnician ? 8 : 6)
            ->get();

        $lowStockProducts = $isTechnician
            ? collect()
            : Product::where('is_active', true)
                ->whereColumn('stock', '<=', 'min_stock')
                ->take(5)
                ->get();

        return view('livewire.dashboard.tenant-dashboard', [
            'canAdd' => ! $isTechnician && $store?->canCreateOrder(),
            'store' => $store,
            'isTechnician' => $isTechnician,
            'hasCommission' => $hasCommission,
            'activeOrdersCount' => $activeOrdersCount,
            'waitingActionCount' => $waitingActionCount,
            'readyOrdersCount' => $readyOrdersCount,
            'completedTodayCount' => $completedTodayCount,
            'completedMonthCount' => $completedMonthCount,
            'revenueToday' => $revenueToday,
            'commissionToday' => $commissionToday,
            'commissionMonth' => $commissionMonth,
            'lowStockCount' => $lowStockCount,
            'overdueOrdersCount' => $overdueOrdersCount,
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
