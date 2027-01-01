<?php

namespace App\Livewire\Service;

use App\Models\ServiceCategory;
use App\Services\TenantContext;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class ServiceCategoryIndex extends Component
{
    use WithPagination;

    public const BADGE_COLORS = [
        'primary' => ['label' => 'Biru', 'dot' => 'bg-blue-600'],
        'indigo' => ['label' => 'Indigo', 'dot' => 'bg-indigo-600'],
        'purple' => ['label' => 'Ungu', 'dot' => 'bg-purple-600'],
        'info' => ['label' => 'Biru Muda', 'dot' => 'bg-sky-500'],
        'success' => ['label' => 'Hijau', 'dot' => 'bg-emerald-500'],
        'warning' => ['label' => 'Oranye', 'dot' => 'bg-amber-500'],
        'danger' => ['label' => 'Merah', 'dot' => 'bg-rose-600'],
        'slate' => ['label' => 'Abu-abu', 'dot' => 'bg-slate-700'],
    ];

    public string $search = '';

    public bool $showCategoryModal = false;

    #[Locked]
    public ?string $editingCategoryId = null;

    public string $name = '';

    public string $description = '';

    public string $badge_color = 'primary';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->reset(['editingCategoryId', 'name', 'description']);
        $this->badge_color = 'primary';
        $this->resetValidation();
        $this->showCategoryModal = true;
    }

    public function editCategory(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $category = ServiceCategory::findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->badge_color = array_key_exists((string) $category->badge_color, self::BADGE_COLORS)
            ? $category->badge_color
            : 'primary';

        $this->resetValidation();
        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'badge_color' => ['required', 'string', Rule::in(array_keys(self::BADGE_COLORS))],
        ]);

        if ($this->editingCategoryId) {
            $category = ServiceCategory::findOrFail($this->editingCategoryId);
            $category->update($validated);
            $message = 'Kategori layanan berhasil diperbarui.';
        } else {
            ServiceCategory::create($validated);
            $message = 'Kategori layanan baru berhasil ditambahkan.';
        }

        $this->showCategoryModal = false;
        $this->reset(['editingCategoryId', 'name', 'description']);
        $this->badge_color = 'primary';

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Kategori Disimpan',
            'message' => $message,
        ]);
    }

    public function deleteCategory(string $id): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $category = ServiceCategory::findOrFail($id);
        $categoryName = $category->name;
        $category->services()->update(['category_id' => null]);
        $category->delete();

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Kategori Dihapus',
            'message' => "Kategori '{$categoryName}' berhasil dihapus.",
        ]);
    }

    public function render()
    {
        $categories = ServiceCategory::withCount('services')
            ->when($this->search, function ($query) {
                $search = trim($this->search);
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12);

        return view('livewire.service.service-category-index', [
            'categories' => $categories,
            'badgeColors' => self::BADGE_COLORS,
        ])->layoutData([
            'title' => 'Kelola Kategori Layanan',
            'breadcrumbs' => [
                ['label' => 'Katalog Servis', 'url' => route('services.index')],
                ['label' => 'Kelola Kategori'],
            ],
        ]);
    }
}
