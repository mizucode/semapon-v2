<?php

namespace App\Livewire\Technician;

use App\Models\StoreMembership;
use App\Models\TechnicianProfile;
use App\Models\User;
use App\Notifications\EmailChanged;
use App\Services\IndonesianPhone;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Manajemen Teknisi', 'breadcrumbs' => [['label' => 'Teknisi']]])]
class TechnicianIndex extends Component
{
    use ChecksPlanAccess;

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showResetPasswordModal = false;

    public string $statusFilter = 'all'; // all, active, inactive

    #[Locked]
    public ?string $editingTechnicianId = null;

    // Form fields
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $specialization = 'All-Round';

    public string $employment_type = 'salary'; // salary (Karyawan / Gaji), commission (Komisi)

    public string $commission_type = 'salary'; // salary, percentage, fixed, profit_split

    public float $commission_rate = 0.0;

    public string $notes = '';

    /** @var list<string> */
    public array $menu_permissions = TechnicianProfile::DEFAULT_MENU_PERMISSIONS;

    public string $membership_status = 'active'; // active, inactive

    public string $new_password = '';

    public function updatedEmploymentType(string $value): void
    {
        if ($value === 'salary') {
            $this->commission_type = 'salary';
            $this->commission_rate = 0.0;
        } elseif ($this->commission_type === 'salary') {
            $this->commission_type = 'percentage';
            $this->commission_rate = 30.0;
        }
    }

    public function updatedCommissionType(string $value): void
    {
        if ($value === 'salary') {
            $this->employment_type = 'salary';
            $this->commission_rate = 0.0;
        } else {
            $this->employment_type = 'commission';
        }
    }

    protected function normalizeCompensationScheme(): void
    {
        if ($this->employment_type === 'salary' || $this->commission_type === 'salary') {
            $this->employment_type = 'salary';
            $this->commission_type = 'salary';
            $this->commission_rate = 0.0;
        } else {
            $this->employment_type = 'commission';
        }
    }

    protected function rules(): array
    {
        $isSalary = $this->employment_type === 'salary';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', new IndonesianPhone],
            'password' => ['required', 'string', 'min:8'],
            'specialization' => ['required', 'string', 'max:100'],
            'employment_type' => ['required', 'in:salary,commission'],
            'commission_type' => $isSalary
                ? ['required', 'in:salary']
                : ['required', 'in:percentage,fixed,profit_split'],
            'commission_rate' => $isSalary
                ? ['nullable', 'numeric', 'min:0']
                : ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'email.unique' => 'Email sudah terdaftar di sistem. Gunakan alamat email lain.',
        ];
    }

    public function openCreateModal(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();

        if (! $store->canAddTechnician()) {
            $this->notifyPlanLimit('technicians', $store->getTechnicianLimit());

            return;
        }

        $this->reset(['name', 'email', 'phone', 'password', 'notes', 'editingTechnicianId']);
        $this->specialization = 'All-Round';
        $this->employment_type = 'salary';
        $this->commission_type = 'salary';
        $this->commission_rate = 0.0;
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function createTechnician(TenantContext $tenantContext): void
    {
        $store = $tenantContext->getStore();

        $this->requirePlanAccess($store->canAddTechnician(), 'technicians', $store->getTechnicianLimit(), 'general');

        $this->normalizeCompensationScheme();
        $validated = $this->validate();

        DB::transaction(function () use ($validated): void {
            $store = $this->lockStore();
            $this->requirePlanAccess($store->canAddTechnician(), 'technicians', $store->getTechnicianLimit(), 'general');
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'status' => 'active',
            ]);

            // Verify membership in this store
            $membership = StoreMembership::firstOrCreate(
                [
                    'store_id' => $store->id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => 'technician',
                    'status' => 'active',
                    'joined_at' => now(),
                ]
            );

            // Create or update technician profile
            TechnicianProfile::updateOrCreate(
                [
                    'store_id' => $store->id,
                    'user_id' => $user->id,
                ],
                [
                    'membership_id' => $membership->id,
                    'specialization' => $validated['specialization'],
                    'commission_type' => $validated['commission_type'],
                    'commission_rate' => $validated['employment_type'] === 'salary' ? 0 : (float) $validated['commission_rate'],
                    'notes' => $validated['notes'] ?: null,
                ]
            );
        });

        $this->showCreateModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Teknisi Ditambahkan',
            'message' => "Akun teknisi {$validated['name']} berhasil dibuat dan siap bertugas.",
        ]);
    }

    public function editTechnician(string $id): void
    {
        $tech = TechnicianProfile::with('user', 'membership')->findOrFail($id);
        $this->editingTechnicianId = $tech->id;
        $this->name = $tech->user->name;
        $this->email = $tech->user->email;
        $this->phone = IndonesianPhone::national($tech->user->phone);
        $this->specialization = $tech->specialization ?? 'All-Round';
        $this->employment_type = $tech->isSalaried() ? 'salary' : 'commission';
        $this->commission_type = $tech->commission_type;
        $this->commission_rate = $tech->isSalaried() ? 0.0 : (float) $tech->commission_rate;
        $this->notes = $tech->notes ?? '';
        $this->menu_permissions = $tech->getEffectiveMenuPermissions();
        $this->membership_status = $tech->membership?->status ?? 'active';

        $this->resetValidation();
        $this->showEditModal = true;
    }

    public function updateTechnician(): void
    {
        $tech = TechnicianProfile::with('user', 'membership')->findOrFail($this->editingTechnicianId);

        $this->normalizeCompensationScheme();
        $isSalary = $this->employment_type === 'salary';

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($tech->user_id)],
            'phone' => ['required', 'string', new IndonesianPhone],
            'specialization' => ['required', 'string', 'max:100'],
            'employment_type' => ['required', 'in:salary,commission'],
            'commission_type' => $isSalary
                ? ['required', 'in:salary']
                : ['required', 'in:percentage,fixed,profit_split'],
            'commission_rate' => $isSalary
                ? ['nullable', 'numeric', 'min:0']
                : ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'menu_permissions' => ['array'],
            'menu_permissions.*' => ['in:'.implode(',', array_keys(TechnicianProfile::AVAILABLE_MENUS))],
            'membership_status' => ['required', 'in:active,inactive'],
        ]);

        DB::transaction(function () use ($tech, $validated, $isSalary): void {
            $store = $this->lockStore();
            $tech->refresh();
            $this->checkMembership($tech);
            $wasInactive = $tech->membership?->status !== 'active';
            if ($wasInactive && $validated['membership_status'] === 'active') {
                $this->requirePlanAccess($store->canAddTechnician(), 'technicians', $store->getTechnicianLimit(), 'membership_status');
            }

            $user = $tech->user;
            $changes = array_intersect_key($validated, array_flip(['name', 'email', 'phone']));
            $user->fill($changes);
            if ($user->isDirty(['name', 'email', 'phone'])) {
                $this->checkExclusiveAccount($tech);
                if ($user->isDirty('email')) {
                    abort_unless(in_array($user->status, ['active', 'pending_email'], true), 403);
                    $previousEmail = $user->getRawOriginal('email');
                    $user->forceFill(['status' => 'pending_email', 'email_verified_at' => null, 'remember_token' => Str::random(60)]);
                    $this->revokeTechnicianSessions($tech);
                    DB::afterCommit(static fn () => Notification::route('mail', $previousEmail)->notify(new EmailChanged));
                }
                $user->save();
            }

            $tech->membership?->update([
                'status' => $validated['membership_status'],
            ]);

            $tech->update([
                'specialization' => $validated['specialization'],
                'commission_type' => $validated['commission_type'],
                'commission_rate' => $isSalary ? 0 : (float) $validated['commission_rate'],
                'notes' => $validated['notes'] ?: null,
                'menu_permissions' => array_values(array_unique($validated['menu_permissions'] ?? [])),
            ]);

        });
        $this->showEditModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Teknisi Diperbarui',
            'message' => 'Data dan skema komisi teknisi berhasil disimpan.',
        ]);
    }

    public function toggleStatus(string $id): void
    {
        DB::transaction(function () use ($id): void {
            $store = $this->lockStore();
            $tech = TechnicianProfile::with('membership')->findOrFail($id);
            $this->checkMembership($tech);
            $newStatus = $tech->membership->status === 'active' ? 'inactive' : 'active';

            if ($newStatus === 'active' && ! $store->canAddTechnician()) {
                $this->notifyPlanLimit('technicians', $store->getTechnicianLimit());

                return;
            }

            $tech->membership->update(['status' => $newStatus]);

            $this->dispatch('toast', [
                'type' => 'info',
                'title' => 'Status Teknisi Berubah',
                'message' => 'Status keanggotaan teknisi kini '.($newStatus === 'active' ? 'Aktif' : 'Nonaktif').'.',
            ]);
        });
    }

    public function openResetPasswordModal(string $id): void
    {
        $this->editingTechnicianId = $id;
        $this->new_password = '';
        $this->resetValidation();
        $this->showResetPasswordModal = true;
    }

    private function checkMembership(TechnicianProfile $tech): void
    {
        abort_unless($tech->membership?->role === 'technician' && $tech->membership->store_id === $tech->store_id
            && $tech->store_id === app(TenantContext::class)->getStoreId()
            && $tech->user_id === $tech->membership->user_id, 403);
    }

    private function checkExclusiveAccount(TechnicianProfile $tech): void
    {
        abort_if($tech->user->memberships()->whereKeyNot($tech->membership_id)->exists()
            || $tech->user->ownedStores()->exists(), 403);
    }

    private function revokeTechnicianSessions(TechnicianProfile $tech): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $tech->user_id)->delete();
        }
    }

    public function resetPassword(): void
    {
        $this->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        $tech = TechnicianProfile::with('user')->findOrFail($this->editingTechnicianId);

        $this->checkMembership($tech);
        $this->checkExclusiveAccount($tech);
        $tech->user->forceFill([
            'password' => Hash::make($this->new_password),
            'remember_token' => Str::random(60),
        ])->save();
        $this->revokeTechnicianSessions($tech);
        Log::info('Technician password reset', ['actor' => auth()->id(), 'target' => $tech->user_id]);
        $this->reset('new_password');

        $this->showResetPasswordModal = false;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Kata Sandi Direset',
            'message' => "Kata sandi untuk teknisi {$tech->user->name} berhasil diperbarui.",
        ]);
    }

    public function render(TenantContext $tenantContext)
    {
        $store = $tenantContext->getStore();
        $allTechnicians = TechnicianProfile::with('user', 'membership')->latest()->get();

        $activeFilterCount = $allTechnicians->filter(fn (TechnicianProfile $tech) => $tech->isActive())->count();
        $inactiveFilterCount = $allTechnicians->count() - $activeFilterCount;

        $technicians = match ($this->statusFilter) {
            'active' => $allTechnicians->filter(fn (TechnicianProfile $tech) => $tech->isActive())->values(),
            'inactive' => $allTechnicians->filter(fn (TechnicianProfile $tech) => ! $tech->isActive())->values(),
            default => $allTechnicians,
        };

        $activeCount = $store ? $store->activeTechniciansCount() : 0;
        $limit = $store ? $store->getTechnicianLimit() : 1;

        return view('livewire.technician.technician-index', [
            'technicians' => $technicians,
            'allCount' => $allTechnicians->count(),
            'activeFilterCount' => $activeFilterCount,
            'inactiveFilterCount' => $inactiveFilterCount,
            'totalJobsCompleted' => $allTechnicians->sum('total_jobs_completed'),
            'totalCommissionEarned' => $allTechnicians->sum('total_commission_earned'),
            'activeCount' => $activeCount,
            'limit' => $limit,
            'activationLimit' => $activeCount >= $limit && $this->showEditModal && $allTechnicians->find($this->editingTechnicianId)?->isActive() === false ? $limit : null,
            'canAdd' => $store && $activeCount < $limit,
        ]);
    }
}
