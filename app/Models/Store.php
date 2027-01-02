<?php

namespace App\Models;

use App\Traits\HasPhone;
use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'owner_id',
    'name',
    'slug',
    'phone',
    'email',
    'address',
    'logo_path',
    'status',
    'is_internal',
    'plan',
    'trial_ends_at',
    'subscription_ends_at',
    'settings',
    'internal_notes',
])]
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory, HasPhone, HasUlids;

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Store $store) {
            if (empty($store->slug)) {
                $slug = Str::slug($store->name);
                $originalSlug = $slug;
                $counter = 1;

                while (static::where('slug', $slug)->exists()) {
                    $slug = "{$originalSlug}-{$counter}";
                    $counter++;
                }

                $store->slug = $slug;
            }
        });

        static::created(function (Store $store) {
            $now = now();

            ServiceCategory::insert([
                [
                    'id' => (string) Str::ulid(),
                    'store_id' => $store->id,
                    'name' => 'Jasa',
                    'description' => 'Layanan jasa perbaikan dan pengerjaan teknisi',
                    'badge_color' => 'blue',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => (string) Str::ulid(),
                    'store_id' => $store->id,
                    'name' => 'Hardware',
                    'description' => 'Perbaikan komponen dan perangkat keras',
                    'badge_color' => 'amber',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            ProductType::insert([
                [
                    'id' => (string) Str::ulid(),
                    'store_id' => $store->id,
                    'name' => 'Sparepart',
                    'slug' => 'sparepart',
                    'description' => 'Suku cadang untuk perbaikan perangkat',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            ProductCategory::insert([
                [
                    'id' => (string) Str::ulid(),
                    'store_id' => $store->id,
                    'name' => 'Baterai',
                    'slug' => 'baterai',
                    'description' => 'Baterai perangkat dan suku cadang daya',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id' => (string) Str::ulid(),
                    'store_id' => $store->id,
                    'name' => 'Layar',
                    'slug' => 'layar',
                    'description' => 'LCD, OLED, dan komponen layar',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        });
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(StoreMembership::class, 'store_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'store_memberships')
            ->withPivot(['id', 'role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function technicians(): HasMany
    {
        return $this->hasMany(TechnicianProfile::class, 'store_id');
    }

    public function activeTechniciansCount(): int
    {
        return $this->technicians()
            ->whereHas('membership', fn ($q) => $q->where('status', 'active'))
            ->count();
    }

    public function getPlanModel(): ?Plan
    {
        return Plan::where('slug', $this->usesFreePlan() ? 'free' : $this->plan)->first();
    }

    public function getTechnicianLimit(): int
    {
        $planModel = $this->getPlanModel();
        if ($planModel) {
            return (int) $planModel->max_technicians;
        }

        $plan = config("semapon.plans.{$this->plan}");

        return (int) ($plan['technicians_limit'] ?? 1);
    }

    public function canAddTechnician(): bool
    {
        return $this->activeTechniciansCount() < $this->getTechnicianLimit();
    }

    public function usesFreePlan(): bool
    {
        return $this->plan === 'free' || (! $this->is_internal && $this->slug !== 'platform-hq' && $this->getSubscriptionState() === 'expired');
    }

    public function getMonthlyOrderLimit(): ?int
    {
        $planModel = $this->getPlanModel();
        if ($planModel) {
            return $planModel->max_orders_monthly;
        }
        if ($this->usesFreePlan()) {
            return (int) config('semapon.free_monthly_order_limit');
        }

        $limit = config("semapon.plans.{$this->plan}.features.order_limit");

        return $limit !== null ? (int) $limit : null;
    }

    public function monthlyOrdersCount(): int
    {
        return ServiceOrder::withoutGlobalScopes()
            ->where('store_id', $this->id)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();
    }

    public function canCreateOrder(): bool
    {
        $limit = $this->getMonthlyOrderLimit();
        if ($limit === null) {
            return true;
        }

        return $this->monthlyOrdersCount() < $limit;
    }

    public function getGracePeriodDays(): int
    {
        return (int) PlatformSetting::getValue('grace_period_days', config('semapon.grace_period_days', 3));
    }

    public function getSubscriptionState(): string
    {
        if ($this->status === 'suspended') {
            return 'suspended';
        }

        if ($this->subscription_ends_at && $this->subscription_ends_at->isFuture()) {
            return 'active';
        }

        if ($this->trial_ends_at && $this->trial_ends_at->isFuture()) {
            return 'trial';
        }

        $latestEnd = $this->subscription_ends_at ?? $this->trial_ends_at;
        if ($latestEnd) {
            $graceEnds = $latestEnd->copy()->addDays($this->getGracePeriodDays());
            if ($graceEnds->isFuture()) {
                return 'grace_period';
            }

            return 'expired';
        }

        return 'active';
    }

    public function isOperationalAccessAllowed(): bool
    {
        return $this->status === 'active';
    }

    public function scopeCommercial($query)
    {
        return $query->where('is_internal', false)->where('slug', '!=', 'platform-hq');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isTrialing(): bool
    {
        return $this->trial_ends_at && $this->trial_ends_at->isFuture();
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key, $default);
    }

    public function getStoreCode(): string
    {
        $code = $this->getSetting('store_code');
        if (! empty($code)) {
            return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
        }

        return strtoupper(substr($this->id, -4));
    }
}
