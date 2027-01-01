<?php

namespace App\Livewire\Inventory;

use App\Models\ProductCategory;
use App\Services\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class ProductCategoryIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showCategoryModal = false;

    #[Locked]
    public ?string $editingCategoryId = null;

    public string $name = '';

    public string $description = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->reset(['editingCategoryId', 'name', 'description']);
        $this->resetValidation();
        $this->showCategoryModal = true;
    }

    public function editCategory(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $category = ProductCategory::findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';

        $this->resetValidation();
        $this->showCategoryModal = true;
    }

    public function saveCategory(TenantContext $tenantContext): void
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

        if ($this->editingCategoryId) {
            $category = ProductCategory::findOrFail($this->editingCategoryId);
            $category->update($payload);
            $message = 'Kategori produk berhasil diperbarui.';
        } else {
            ProductCategory::create([
                'store_id' => $tenantContext->getStore()->id,
                ...$payload,
            ]);
            $message = 'Kategori produk baru berhasil ditambahkan.';
        }

        $this->showCategoryModal = false;
        $this->reset(['editingCategoryId', 'name', 'description']);

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Kategori Disimpan',
            'message' => $message,
        ]);
    }

    public function deleteCategory(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $category = ProductCategory::findOrFail($id);
        $categoryName = $category->name;
        $category->products()->update(['category_id' => null]);
        $category->delete();

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Kategori Dihapus',
            'message' => "Kategori '{$categoryName}' berhasil dihapus.",
        ]);
    }

    public function render()
    {
        $categories = ProductCategory::withCount('products')
            ->when($this->search, function ($query) {
                $search = trim($this->search);
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.inventory.product-category-index', [
            'categories' => $categories,
        ])->layoutData([
            'title' => 'Kelola Kategori Produk',
            'breadcrumbs' => [
                ['label' => 'Inventaris & Sparepart', 'url' => route('inventory.index')],
                ['label' => 'Kelola Kategori'],
            ],
        ]);
    }
}
