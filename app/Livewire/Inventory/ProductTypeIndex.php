<?php

namespace App\Livewire\Inventory;

use App\Models\Product;
use App\Models\ProductType;
use App\Services\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class ProductTypeIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showTypeModal = false;

    #[Locked]
    public ?string $editingTypeId = null;

    public string $name = '';

    public string $description = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->reset(['editingTypeId', 'name', 'description']);
        $this->resetValidation();
        $this->showTypeModal = true;
    }

    public function editType(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $type = ProductType::findOrFail($id);
        $this->editingTypeId = $type->id;
        $this->name = $type->name;
        $this->description = $type->description ?? '';

        $this->resetValidation();
        $this->showTypeModal = true;
    }

    public function saveType(TenantContext $tenantContext): void
    {
        abort_if($tenantContext->isTechnician(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'name' => trim($validated['name']),
            'description' => $validated['description'] ? trim($validated['description']) : null,
        ];

        if ($this->editingTypeId) {
            $type = ProductType::findOrFail($this->editingTypeId);
            $type->update($payload);
            $message = 'Tipe produk berhasil diperbarui.';
        } else {
            ProductType::create([
                'store_id' => $tenantContext->getStore()->id,
                ...$payload,
            ]);
            $message = 'Tipe produk baru berhasil ditambahkan.';
        }

        $this->showTypeModal = false;
        $this->reset(['editingTypeId', 'name', 'description']);

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Tipe Produk Disimpan',
            'message' => $message,
        ]);
    }

    public function deleteType(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $type = ProductType::findOrFail($id);
        $typeName = $type->name;
        $type->delete();

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Tipe Produk Dihapus',
            'message' => "Tipe produk '{$typeName}' berhasil dihapus.",
        ]);
    }

    public function render(TenantContext $tenantContext)
    {
        $store = $tenantContext->getStore();
        if ($store) {
            ProductType::ensureDefaultsForStore($store->id);
        }

        $types = ProductType::query()
            ->when($this->search, function ($query) {
                $search = trim($this->search);
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12);

        $productCounts = Product::query()
            ->selectRaw('type, COUNT(*) as total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return view('livewire.inventory.product-type-index', [
            'types' => $types,
            'productCounts' => $productCounts,
        ])->layoutData([
            'title' => 'Kelola Tipe Produk',
            'breadcrumbs' => [
                ['label' => 'Inventaris & Sparepart', 'url' => route('inventory.index')],
                ['label' => 'Kelola Tipe Produk'],
            ],
        ]);
    }
}
