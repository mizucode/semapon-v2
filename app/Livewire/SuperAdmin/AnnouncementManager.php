<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformAnnouncement;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class AnnouncementManager extends PlatformComponent
{
    use WithPagination;

    public bool $showModal = false;

    #[Locked]
    public ?string $editingId = null;

    public string $title = '';

    public string $content = '';

    public string $category = 'info';

    public string $target_plan_slug = '';

    public string $expires_at = '';

    public bool $is_active = true;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function editAnnouncement(string $id): void
    {
        $item = PlatformAnnouncement::findOrFail($id);
        $this->editingId = $item->id;
        $this->title = $item->title;
        $this->content = $item->content;
        $this->category = $item->category;
        $this->target_plan_slug = $item->target_plan_slug ?? '';
        $this->expires_at = $item->expires_at ? $item->expires_at->format('Y-m-d') : '';
        $this->is_active = (bool) $item->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function saveAnnouncement(SuperAdminService $adminService): void
    {
        $validated = $this->validate([
            'title' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:3000'],
            'category' => ['required', 'in:info,feature,maintenance'],
            'target_plan_slug' => ['nullable', 'string', 'max:64'],
            'expires_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'title' => $validated['title'],
            'content' => $validated['content'],
            'category' => $validated['category'],
            'target_plan_slug' => $validated['target_plan_slug'] !== '' ? $validated['target_plan_slug'] : null,
            'expires_at' => $validated['expires_at'] ? $validated['expires_at'].' 23:59:59' : null,
            'is_active' => (bool) $validated['is_active'],
            'published_at' => now(),
            'created_by' => Auth::id(),
        ];

        $actor = Auth::user();

        if ($this->editingId) {
            $item = PlatformAnnouncement::findOrFail($this->editingId);
            $item->update($payload);
            $adminService->logAction($actor, 'announcement.updated', "Memperbarui pengumuman '{$item->title}'", 'announcement', $item->id);
            $msg = 'Pengumuman berhasil diperbarui.';
        } else {
            $item = PlatformAnnouncement::create($payload);
            $adminService->logAction($actor, 'announcement.created', "Menerbitkan pengumuman '{$item->title}'", 'announcement', $item->id);
            $msg = 'Pengumuman berhasil diterbitkan.';
        }

        $this->closeModal();
        $this->dispatch('toast', ['type' => 'success', 'title' => 'Tersimpan', 'message' => $msg]);
    }

    public function toggleActive(string $id, SuperAdminService $adminService): void
    {
        $item = PlatformAnnouncement::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        $adminService->logAction(
            Auth::user(),
            'announcement.toggled',
            ($item->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." pengumuman '{$item->title}'",
            'announcement',
            $item->id,
        );
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->title = '';
        $this->content = '';
        $this->category = 'info';
        $this->target_plan_slug = '';
        $this->expires_at = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $announcements = PlatformAnnouncement::with('creator')->latest()->paginate(15);
        $plans = Plan::active()->orderBy('price_monthly')->get();

        return view('livewire.super-admin.announcement-manager', [
            'announcements' => $announcements,
            'plans' => $plans,
        ])->layoutData([
            'title' => 'Pengumuman Platform',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Pengumuman'],
            ],
        ]);
    }
}
