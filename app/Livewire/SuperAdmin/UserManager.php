<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Store;
use App\Models\User;
use App\Services\SuperAdminService;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class UserManager extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public string $storeFilter = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public bool $showStatusModal = false;

    #[Locked]
    public ?string $statusTargetUserId = null;

    public string $statusAction = 'suspend'; // suspend | reactivate

    public string $statusReason = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStoreFilter(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openStatusModal(string $userId, string $action): void
    {
        $user = User::findOrFail($userId);

        if ($action === 'suspend' && $user->id === Auth::id()) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Aksi Ditolak',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);

            return;
        }

        $this->statusTargetUserId = $user->id;
        $this->statusAction = $action === 'reactivate' ? 'reactivate' : 'suspend';
        $this->statusReason = '';
        $this->resetValidation();
        $this->showStatusModal = true;
    }

    public function closeStatusModal(): void
    {
        $this->showStatusModal = false;
        $this->statusTargetUserId = null;
        $this->statusReason = '';
        $this->resetValidation();
    }

    public function confirmStatusChange(SuperAdminService $adminService): void
    {
        if (! $this->statusTargetUserId) {
            return;
        }

        $rules = $this->statusAction === 'suspend'
            ? ['statusReason' => 'required|string|min:5|max:500']
            : ['statusReason' => 'nullable|string|max:500'];

        $this->validate($rules, [
            'statusReason.required' => 'Alasan penonaktifan akun wajib diisi.',
            'statusReason.min' => 'Alasan minimal 5 karakter.',
        ]);

        $target = User::where('status', '!=', 'pending_email')->findOrFail($this->statusTargetUserId);
        $actor = Auth::user();

        try {
            if ($this->statusAction === 'reactivate') {
                $adminService->reactivateUser($target, $this->statusReason ?: 'Diaktifkan kembali oleh Super Admin', $actor);
                $this->dispatch('toast', [
                    'type' => 'success',
                    'title' => 'Akun Diaktifkan',
                    'message' => "Akun '{$target->name}' berhasil diaktifkan kembali.",
                ]);
            } else {
                $adminService->suspendUser($target, $this->statusReason, $actor);
                $this->dispatch('toast', [
                    'type' => 'info',
                    'title' => 'Akun Dinonaktifkan',
                    'message' => "Akun '{$target->name}' telah dinonaktifkan dan seluruh sesinya dicabut.",
                ]);
            }
        } catch (Exception $e) {
            $this->dispatch('toast', [
                'type' => 'error',
                'title' => 'Gagal Memproses',
                'message' => $e->getMessage(),
            ]);
        }

        $this->closeStatusModal();
    }

    public function sendPasswordReset(string $userId, SuperAdminService $adminService): void
    {
        $target = User::findOrFail($userId);
        $status = $adminService->sendPasswordResetLink($target, Auth::user());

        $isSent = $status === Password::RESET_LINK_SENT;
        $this->dispatch('toast', [
            'type' => $isSent ? 'success' : 'info',
            'title' => $isSent ? 'Tautan Reset Terkirim' : 'Permintaan Reset Diproses',
            'message' => $isSent
                ? "Tautan reset password telah dikirim ke {$target->email}."
                : __($status),
        ]);
    }

    public function revokeSessions(string $userId, SuperAdminService $adminService): void
    {
        $target = User::findOrFail($userId);
        $count = $adminService->revokeUserSessions($target, 'Pencabutan sesi manual oleh Super Admin', Auth::user());

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Sesi Dicabut',
            'message' => "Semua sesi aktif untuk '{$target->name}' telah dicabut ({$count} sesi dibersihkan).",
        ]);
    }

    public function render()
    {
        $query = User::query()
            ->with(['memberships.store']);

        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(function ($q) use ($needle) {
                $q->where('name', 'like', "%{$needle}%")
                    ->orWhere('email', 'like', "%{$needle}%")
                    ->orWhere('phone', 'like', "%{$needle}%");
            });
        }

        if ($this->storeFilter !== '') {
            $query->whereHas('memberships', fn ($mq) => $mq->where('store_id', $this->storeFilter));
        }

        if ($this->roleFilter !== '') {
            $query->whereHas('memberships', fn ($mq) => $mq->where('role', $this->roleFilter));
        }

        if ($this->statusFilter !== '') {
            $query->where('status', $this->statusFilter);
        }

        $users = $query->latest()->paginate(15);

        $userIds = $users->pluck('id')->all();
        $sessionCounts = ! empty($userIds)
            ? DB::table('sessions')
                ->whereIn('user_id', $userIds)
                ->selectRaw('user_id, COUNT(*) as total')
                ->groupBy('user_id')
                ->pluck('total', 'user_id')
            : collect();

        $stores = Store::withoutGlobalScopes()
            ->commercial()
            ->orderBy('name')
            ->get(['id', 'name']);

        $statusTargetUser = $this->statusTargetUserId ? User::find($this->statusTargetUserId) : null;

        return view('livewire.super-admin.user-manager', [
            'users' => $users,
            'stores' => $stores,
            'sessionCounts' => $sessionCounts,
            'statusTargetUser' => $statusTargetUser,
        ])->layoutData([
            'title' => 'Kelola Pengguna',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Kelola Pengguna'],
            ],
        ]);
    }
}
