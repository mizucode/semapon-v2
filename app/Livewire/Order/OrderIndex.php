<?php

namespace App\Livewire\Order;

use App\Models\Customer;
use App\Models\CustomerDevice;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\StartsServiceOrders;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Daftar Order Servis', 'breadcrumbs' => [['label' => 'Order Servis']]])]
class OrderIndex extends Component
{
    use StartsServiceOrders;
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

    public function render(TenantContext $tenantContext): View
    {
        $isTechnician = $tenantContext->isTechnician();
        $userId = auth()->id();

        $technicians = $isTechnician
            ? collect()
            : TechnicianProfile::with('user:id,name')->get(['id', 'user_id']);

        $storeId = $tenantContext->getStoreId();
        $technicianId = $isTechnician ? $userId : null;
        $orders = ServiceOrder::orderListQuery($storeId, $technicianId)->with(['customer:id,name,phone', 'device:id,brand,model', 'technician:id,name'])
            ->select(['id', 'order_number', 'created_at', 'status', 'complaints', 'customer_id', 'customer_device_id', 'technician_id'])
            ->when(trim($this->search) !== '', function (Builder $query): void {
                $pattern = '%'.trim($this->search).'%';
                $customers = Customer::select('id')->where(function (Builder $customers) use ($pattern): void {
                    $customers->where('name', 'like', $pattern)->orWherePhoneMatches(trim($this->search));
                });
                $devices = CustomerDevice::select('id')->where(function (Builder $devices) use ($pattern): void {
                    $devices->where('brand', 'like', $pattern)->orWhere('model', 'like', $pattern)->orWhere('imei', 'like', $pattern);
                });
                $query->where(function (Builder $matches) use ($pattern, $customers, $devices): void {
                    $matches->where('order_number', 'like', $pattern)
                        ->orWhereIn('customer_id', $customers)
                        ->orWhereIn('customer_device_id', $devices);
                });
            })
            ->when($this->statusFilter, fn (Builder $query) => $query->where('status', $this->statusFilter))
            ->when(! $isTechnician && $this->technicianFilter, fn (Builder $query) => $query->where('technician_id', $this->technicianFilter))
            ->latest()->orderByDesc('id')
            ->paginate(20);

        $stats = ServiceOrder::cachedStatistics($storeId, $technicianId);

        return view('livewire.order.order-index', [
            'canAdd' => ! $isTechnician && $tenantContext->getStore()?->canCreateOrder(),
            'orders' => $orders,
            'technicians' => $technicians,
            'stats' => $stats,
            'isTechnician' => $isTechnician,
        ]);
    }
}
