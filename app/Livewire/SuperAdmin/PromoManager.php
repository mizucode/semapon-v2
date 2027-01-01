<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\Promo;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class PromoManager extends PlatformComponent
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    #[Locked]
    public ?string $editingPromoId = null;

    public string $code = '';

    public string $name = '';

    public string $discount_type = 'percent';

    public string $discount_value = '10';

    public string $max_discount = '';

    public int $bonus_trial_days = 0;

    public string $usage_limit = '';

    public string $target_plan_slug = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public bool $is_active = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function editPromo(string $promoId): void
    {
        $promo = Promo::findOrFail($promoId);
        $this->editingPromoId = $promo->id;
        $this->code = $promo->code;
        $this->name = $promo->name;
        $this->discount_type = $promo->discount_type;
        $this->discount_value = (string) (int) $promo->discount_value;
        $this->max_discount = $promo->max_discount !== null ? (string) (int) $promo->max_discount : '';
        $this->bonus_trial_days = (int) $promo->bonus_trial_days;
        $this->usage_limit = $promo->usage_limit !== null ? (string) $promo->usage_limit : '';
        $this->target_plan_slug = $promo->target_plan_slug ?? '';
        $this->starts_at = $promo->starts_at ? $promo->starts_at->format('Y-m-d') : '';
        $this->ends_at = $promo->ends_at ? $promo->ends_at->format('Y-m-d') : '';
        $this->is_active = (bool) $promo->is_active;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function savePromo(SuperAdminService $adminService): void
    {
        $this->code = strtoupper(trim($this->code));

        $validated = $this->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('promos', 'code')->ignore($this->editingPromoId)],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', 'in:percent,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'bonus_trial_days' => ['required', 'integer', 'min:0', 'max:90'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'target_plan_slug' => ['nullable', 'string', 'max:64'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'discount_type' => $validated['discount_type'],
            'discount_value' => (float) $validated['discount_value'],
            'max_discount' => $validated['max_discount'] !== null && $validated['max_discount'] !== '' ? (float) $validated['max_discount'] : null,
            'bonus_trial_days' => (int) $validated['bonus_trial_days'],
            'usage_limit' => $validated['usage_limit'] !== null && $validated['usage_limit'] !== '' ? (int) $validated['usage_limit'] : null,
            'target_plan_slug' => $validated['target_plan_slug'] !== null && $validated['target_plan_slug'] !== '' ? $validated['target_plan_slug'] : null,
            'starts_at' => $validated['starts_at'] ? $validated['starts_at'].' 00:00:00' : null,
            'ends_at' => $validated['ends_at'] ? $validated['ends_at'].' 23:59:59' : null,
            'is_active' => (bool) $validated['is_active'],
        ];

        $actor = Auth::user();

        if ($this->editingPromoId) {
            $promo = Promo::findOrFail($this->editingPromoId);
            $promo->update($payload);
            $adminService->logAction($actor, 'promo.updated', "Memperbarui promo {$promo->code}", 'promo', $promo->id);
            $msg = "Promo {$promo->code} berhasil diperbarui.";
        } else {
            $promo = Promo::create($payload);
            $adminService->logAction($actor, 'promo.created', "Membuat promo {$promo->code}", 'promo', $promo->id);
            $msg = "Promo {$promo->code} berhasil dibuat.";
        }

        $this->closeModal();
        $this->dispatch('toast', ['type' => 'success', 'title' => 'Promo Disimpan', 'message' => $msg]);
    }

    public function toggleActive(string $promoId, SuperAdminService $adminService): void
    {
        $promo = Promo::findOrFail($promoId);
        $promo->update(['is_active' => ! $promo->is_active]);

        $adminService->logAction(
            Auth::user(),
            'promo.toggled',
            ($promo->is_active ? 'Mengaktifkan' : 'Menonaktifkan')." promo {$promo->code}",
            'promo',
            $promo->id,
        );
    }

    protected function resetForm(): void
    {
        $this->editingPromoId = null;
        $this->code = '';
        $this->name = '';
        $this->discount_type = 'percent';
        $this->discount_value = '10';
        $this->max_discount = '';
        $this->bonus_trial_days = 0;
        $this->usage_limit = '';
        $this->target_plan_slug = '';
        $this->starts_at = '';
        $this->ends_at = '';
        $this->is_active = true;
        $this->resetValidation();
    }

    public function render()
    {
        $query = Promo::query()->latest();
        if ($this->search !== '') {
            $needle = trim($this->search);
            $query->where(fn ($q) => $q->where('code', 'like', "%{$needle}%")->orWhere('name', 'like', "%{$needle}%"));
        }

        $promos = $query->paginate(15);
        $plans = Plan::active()->orderBy('price_monthly')->get();

        return view('livewire.super-admin.promo-manager', [
            'promos' => $promos,
            'plans' => $plans,
        ])->layoutData([
            'title' => 'Promo & Voucher',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Promo & Voucher'],
            ],
        ]);
    }
}
