<?php

namespace App\Livewire\Service;

use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\PlanAccess;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['title' => 'Katalog Layanan', 'breadcrumbs' => [['label' => 'Katalog Layanan']]])]
class ServiceCatalog extends Component
{
    use ChecksPlanAccess;
    use WithPagination;

    public string $search = '';

    public string $selectedCategory = '';

    public string $statusFilter = '';

    public bool $showServiceModal = false;

    public bool $showCategoryModal = false;

    #[Locked]
    public ?string $editingServiceId = null;

    // Service fields
    public string $category_id = '';

    public string $name = '';

    public string $description = '';

    public float $price = 0;

    public int $warranty_days = 30;

    public bool $is_active = true;

    // Category field
    public string $new_category_name = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingSelectedCategory(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateServiceModal(TenantContext $tenantContext): void
    {
        abort_if($tenantContext->isTechnician(), 403);

        $store = $tenantContext->getStore();
        $limit = PlanAccess::reachedCatalogLimit($store, 'services');
        if ($limit !== null) {
            $this->notifyPlanLimit('services', $limit);

            return;
        }

        $this->reset(['name', 'description', 'price', 'editingServiceId', 'category_id']);
        $this->warranty_days = (int) ($store ? $store->getSetting('default_warranty_days', 30) : 30);
        $this->is_active = true;
        $this->resetValidation();
        $this->showServiceModal = true;
    }

    public function saveService(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $validated = $this->validate([
            'category_id' => ['nullable', Rule::exists('service_categories', 'id')->where('store_id', app(TenantContext::class)->getStoreId())],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'warranty_days' => ['required', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $message = DB::transaction(function () use ($validated): string {
            $store = $this->lockStore();
            $service = $this->editingServiceId ? Service::findOrFail($this->editingServiceId) : null;
            if ($this->is_active && ! $service?->is_active) {
                $this->checkQuota($store, 'services', PlanAccess::activeCatalogCount($store, 'services') + 1);
            }
            if ($service) {
                $service->update($validated);
                $message = 'Layanan servis berhasil diperbarui.';
            } else {
                Service::create($validated);
                $message = 'Layanan servis baru berhasil ditambahkan ke katalog.';
            }

            return $message;
        });
        $this->showServiceModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Katalog Disimpan',
            'message' => $message,
        ]);
    }

    public function editService(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $service = Service::findOrFail($id);
        $this->editingServiceId = $service->id;
        $this->category_id = $service->category_id ?? '';
        $this->name = $service->name;
        $this->description = $service->description ?? '';
        $this->price = (float) $service->price;
        $this->warranty_days = $service->warranty_days;
        $this->is_active = $service->is_active;

        $this->resetValidation();
        $this->showServiceModal = true;
    }

    public function toggleServiceStatus(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $service = DB::transaction(function () use ($id): Service {
            $store = $this->lockStore();
            $service = Service::findOrFail($id);
            if (! $service->is_active) {
                $this->checkQuota($store, 'services', PlanAccess::activeCatalogCount($store, 'services') + 1);
            }
            $service->update(['is_active' => ! $service->is_active]);

            return $service;
        });

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Status Layanan Diubah',
            'message' => "Layanan {$service->name} kini ".($service->is_active ? 'Aktif' : 'Nonaktif').'.',
        ]);
    }

    public function createCategory(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->validate([
            'new_category_name' => ['required', 'string', 'max:100'],
        ]);

        ServiceCategory::create([
            'name' => $this->new_category_name,
        ]);

        $this->reset('new_category_name');
        $this->showCategoryModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Kategori Ditambahkan',
            'message' => 'Kategori layanan servis berhasil dibuat.',
        ]);
    }

    public function render(TenantContext $tenantContext)
    {
        $isTechnician = $tenantContext->isTechnician();
        $categories = ServiceCategory::latest()->get();

        $services = Service::with('category')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%"))
            ->when($this->selectedCategory, fn ($q) => $q->where('category_id', $this->selectedCategory))
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(12);

        $stats = [
            'total' => Service::count(),
            'active' => Service::where('is_active', true)->count(),
            'inactive' => Service::where('is_active', false)->count(),
            'categories' => $categories->count(),
        ];

        $reachedLimit = $isTechnician ? null : PlanAccess::reachedCatalogLimit($tenantContext->getStore(), 'services', $stats['active']);
        $activationBlocked = $reachedLimit !== null && $this->showServiceModal && $this->editingServiceId
            && Service::whereKey($this->editingServiceId)->where('is_active', false)->exists();

        return view('livewire.service.service-catalog', [
            'isTechnician' => $isTechnician,
            'canAdd' => ! $isTechnician && $reachedLimit === null,
            'reachedLimit' => $reachedLimit,
            'activationLimit' => $activationBlocked ? $reachedLimit : null,
            'services' => $services,
            'categories' => $categories,
            'stats' => $stats,
        ]);
    }
}
