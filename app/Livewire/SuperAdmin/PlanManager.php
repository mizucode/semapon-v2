<?php

namespace App\Livewire\SuperAdmin;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Store;
use App\Services\PlanAccess;
use App\Services\SuperAdminService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;

#[Layout('components.layouts.app')]
class PlanManager extends PlatformComponent
{
    public string $statusFilter = 'active'; // active, archived, all

    public bool $showModal = false;

    public array $features = [];

    #[Locked]
    public ?string $editingPlanId = null;

    public string $name = '';

    public string $slug = '';

    public string $price_monthly = '0';

    public string $price_yearly = '0';

    public int $max_technicians = 1;

    public string $max_orders_monthly = '';

    public int $trial_days = 14;

    public int $sort_order = 0;

    public bool $is_active = true;

    public bool $is_recommended = false;

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function editPlan(string $planId): void
    {
        $plan = Plan::findOrFail($planId);
        $this->editingPlanId = $plan->id;
        $this->features = array_intersect_key(PlanAccess::forPlan($plan), PlanAccess::LIMITS + PlanAccess::FLAGS);
        $this->name = $plan->name;
        $this->slug = $plan->slug;
        $this->price_monthly = (string) (int) $plan->price_monthly;
        $this->price_yearly = (string) (int) $plan->price_yearly;
        $this->max_technicians = (int) $plan->max_technicians;
        $this->max_orders_monthly = $plan->max_orders_monthly !== null ? (string) $plan->max_orders_monthly : '';
        $this->trial_days = $plan->slug === 'pro'
            ? (int) PlatformSetting::getValue('default_trial_days', $plan->trial_days)
            : (int) $plan->trial_days;
        $this->sort_order = (int) ($plan->sort_order ?? 0);
        $this->is_active = (bool) $plan->is_active;
        $this->is_recommended = (bool) $plan->is_recommended;
        $this->resetValidation();
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function savePlan(SuperAdminService $adminService): void
    {
        $slugToValidate = $this->slug !== '' ? Str::slug($this->slug) : Str::slug($this->name);
        $this->slug = $slugToValidate;

        $existing = $this->editingPlanId ? Plan::findOrFail($this->editingPlanId) : null;
        $rules = [];
        foreach (PlanAccess::LIMITS as $key => $label) {
            $rules['features.'.$key] = ['present', 'nullable', 'integer', $key === 'report_days' ? 'min:1' : 'min:0', 'max:999999'];
        }
        foreach (PlanAccess::FLAGS as $key => $label) {
            $rules['features.'.$key] = ['required', 'boolean'];
        }
        $validated = $this->validate([
            ...$rules,
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:20', Rule::in([$existing?->slug ?? $this->slug]), Rule::unique('plans', 'slug')->ignore($this->editingPlanId)],
            'price_monthly' => ['required', 'numeric', 'min:0'],
            'price_yearly' => ['required', 'numeric', 'min:0'],
            'max_technicians' => ['required', 'integer', 'min:0', 'max:9999'],
            'max_orders_monthly' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'trial_days' => ['required', 'integer', 'min:0', $this->slug === 'pro' ? 'max:90' : 'max:365'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_recommended' => ['boolean'],
        ]);

        $features = $existing?->features ?? [];
        foreach (PlanAccess::LIMITS as $key => $label) {
            $value = $validated['features'][$key];
            $features[$key] = $value === null || $value === '' ? null : (int) $value;
        }
        foreach (PlanAccess::FLAGS as $key => $label) {
            $features[$key] = (bool) $validated['features'][$key];
        }
        $payload = [
            'features' => $features,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'price_monthly' => (float) $validated['price_monthly'],
            'price_yearly' => (float) $validated['price_yearly'],
            'max_technicians' => (int) $validated['max_technicians'],
            'max_orders_monthly' => $validated['max_orders_monthly'] !== null && $validated['max_orders_monthly'] !== ''
                ? (int) $validated['max_orders_monthly']
                : null,
            'trial_days' => (int) $validated['trial_days'],
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
            'is_recommended' => (bool) $validated['is_recommended'],
        ];

        if ($this->slug === 'free') {
            $payload['price_monthly'] = $payload['price_yearly'] = 0;
            $payload['is_active'] = true;
        }
        $actor = Auth::user();

        if ($this->editingPlanId) {
            $plan = Plan::findOrFail($this->editingPlanId);
            $before = $plan->only(['features', 'name', 'price_monthly', 'price_yearly', 'max_technicians', 'max_orders_monthly', 'trial_days', 'is_active']);
            $plan->update($payload);
            if ($plan->slug === 'pro') {
                PlatformSetting::setValue('default_trial_days', $payload['trial_days'], 'integer', $actor->id);
            }

            $adminService->logAction(
                actor: $actor,
                action: 'plan.updated',
                description: "Memperbarui paket '{$plan->name}'",
                targetType: 'plan',
                targetId: $plan->id,
                beforeState: $before,
                afterState: $plan->only(['features', 'name', 'price_monthly', 'price_yearly', 'max_technicians', 'max_orders_monthly', 'trial_days', 'is_active']),
            );

            $message = "Paket '{$plan->name}' berhasil diperbarui.";
        } else {
            $plan = Plan::create($payload);

            $adminService->logAction(
                actor: $actor,
                action: 'plan.created',
                description: "Membuat paket baru '{$plan->name}'",
                targetType: 'plan',
                targetId: $plan->id,
                afterState: $plan->only(['features', 'name', 'slug', 'price_monthly', 'price_yearly', 'max_technicians', 'max_orders_monthly']),
            );

            $message = "Paket baru '{$plan->name}' berhasil ditambahkan.";
        }

        $this->closeModal();
        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Paket Disimpan',
            'message' => $message,
        ]);
    }

    public function toggleArchive(string $planId, SuperAdminService $adminService): void
    {
        $plan = Plan::findOrFail($planId);
        $actor = Auth::user();

        abort_if($plan->slug === 'free', 403);
        if ($plan->isArchived()) {
            $plan->update([
                'archived_at' => null,
                'is_active' => true,
            ]);

            $adminService->logAction(
                actor: $actor,
                action: 'plan.restored',
                description: "Mengaktifkan kembali paket '{$plan->name}' dari arsip",
                targetType: 'plan',
                targetId: $plan->id,
            );

            $this->dispatch('toast', [
                'type' => 'success',
                'title' => 'Paket Dipulihkan',
                'message' => "Paket '{$plan->name}' kini aktif kembali.",
            ]);
        } else {
            $plan->update([
                'archived_at' => now(),
                'is_active' => false,
            ]);

            $adminService->logAction(
                actor: $actor,
                action: 'plan.archived',
                description: "Mengarsipkan paket '{$plan->name}'",
                targetType: 'plan',
                targetId: $plan->id,
            );

            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Paket Diarsipkan',
                'message' => "Paket '{$plan->name}' telah diarsipkan. Toko lama tetap mempertahankan hak paketnya.",
            ]);
        }
    }

    protected function resetForm(): void
    {
        $this->features = PlanAccess::defaults('custom');
        $this->editingPlanId = null;
        $this->name = '';
        $this->slug = '';
        $this->price_monthly = '0';
        $this->price_yearly = '0';
        $this->max_technicians = 1;
        $this->max_orders_monthly = '';
        $this->trial_days = 14;
        $this->sort_order = 0;
        $this->is_active = true;
        $this->is_recommended = false;
        $this->resetValidation();
    }

    public function render()
    {
        $query = Plan::query()->orderBy('sort_order')->orderBy('price_monthly');

        if ($this->statusFilter === 'active') {
            $query->whereNull('archived_at');
        } elseif ($this->statusFilter === 'archived') {
            $query->whereNotNull('archived_at');
        }

        $plans = $query->get();

        $cutoff = now()->subDays((new Store)->getGracePeriodDays());
        $storeCounts = Store::withoutGlobalScopes()
            ->commercial()
            ->selectRaw("CASE WHEN status != 'suspended' AND COALESCE(subscription_ends_at, trial_ends_at) <= ? AND (trial_ends_at IS NULL OR trial_ends_at <= ?) THEN 'free' ELSE plan END AS effective_plan, COUNT(*) as total", [$cutoff, now()])
            ->groupBy('effective_plan')
            ->pluck('total', 'effective_plan');

        return view('livewire.super-admin.plan-manager', [
            'plans' => $plans,
            'storeCounts' => $storeCounts,
        ])->layoutData([
            'title' => 'Paket & Harga',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Paket & Harga'],
            ],
        ]);
    }
}
