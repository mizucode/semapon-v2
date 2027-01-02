<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\TenantContext;
use App\Traits\HasPhone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'avatar_path', 'status', 'last_login_at', 'password'])]
#[Hidden(['google_id', 'password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPhone, HasUlids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'needs_password_setup' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if ($user->isDirty('password') && $user->needs_password_setup) {
                $user->needs_password_setup = false;
            }
        });
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(StoreMembership::class, 'user_id');
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'store_memberships')
            ->withPivot(['id', 'role', 'status', 'joined_at'])
            ->withTimestamps();
    }

    public function ownedStores(): HasMany
    {
        return $this->hasMany(Store::class, 'owner_id');
    }

    public function currentMembership(?string $storeId = null): ?StoreMembership
    {
        $query = $this->memberships()->where('status', 'active');

        if ($storeId) {
            $query->where('store_id', $storeId);
        }

        return $query->first();
    }

    public function isSuperAdmin(): bool
    {
        return $this->memberships()
            ->whereHas('user', fn ($query) => $query->where('status', 'active'))
            ->where('role', 'super_admin')
            ->where('status', 'active')
            ->exists();
    }

    public function hasPermission(string $permissionSlug, ?string $storeId = null): bool
    {
        $tenantContext = app(TenantContext::class);
        $storeId = $storeId ?? $tenantContext->getStoreId();

        $membership = $this->memberships()
            ->where('status', 'active')
            ->when($storeId, fn ($q) => $q->where('store_id', $storeId))
            ->first();

        return $membership ? $membership->hasPermission($permissionSlug) : false;
    }
}
