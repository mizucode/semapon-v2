<?php

namespace App\Services;

use App\Models\ServiceOrder;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SuperAdminActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SuperAdminService
{
    public function __construct(private readonly PlatformAnalyticsService $analytics) {}

    /**
     * Record a Super Admin audit log entry without storing secrets or tokens.
     *
     * @param  array<string, mixed>|null  $beforeState
     * @param  array<string, mixed>|null  $afterState
     */
    public function logAction(
        ?User $actor,
        string $action,
        string $description,
        ?string $targetType = null,
        ?string $targetId = null,
        ?string $storeId = null,
        ?string $reason = null,
        ?array $beforeState = null,
        ?array $afterState = null
    ): SuperAdminActivityLog {
        $actor ??= Auth::user();

        return SuperAdminActivityLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'store_id' => $storeId,
            'description' => $description,
            'reason' => $reason,
            'before_state' => $beforeState,
            'after_state' => $afterState,
            'ip_address' => request()?->ip(),
        ]);
    }

    /**
     * Get platform-wide aggregated metrics excluding internal platform stores.
     *
     * @return array<string, int|float>
     */
    public function getPlatformOverview(): array
    {
        $commercialQuery = Store::withoutGlobalScopes()->commercial();

        $totalStores = (clone $commercialQuery)->count();
        $activeStores = (clone $commercialQuery)->where('status', 'active')->count();
        $suspendedStores = (clone $commercialQuery)->where('status', 'suspended')->count();
        $trialStores = (clone $commercialQuery)
            ->where('status', 'active')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '>', now())
            ->count();

        $expiringSoonStores = (clone $commercialQuery)
            ->where('status', 'active')
            ->where(function ($q) {
                $q->whereBetween('subscription_ends_at', [now(), now()->addDays(7)])
                    ->orWhereBetween('trial_ends_at', [now(), now()->addDays(7)]);
            })
            ->count();

        $totalUsers = User::count();
        $totalOrders = ServiceOrder::withoutGlobalScopes()->count();
        $totalSubscriptions = Subscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->count();

        $pendingInvoices = SubscriptionPayment::where('status', 'pending')
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->count();

        return [
            'total_tenants' => $totalStores,
            'active_tenants' => $activeStores,
            'suspended_tenants' => $suspendedStores,
            'trial_tenants' => $trialStores,
            'expiring_soon_tenants' => $expiringSoonStores,
            'total_users' => $totalUsers,
            'total_orders' => $totalOrders,
            'total_subscriptions' => $totalSubscriptions,
            'pending_invoices' => $pendingInvoices,
            'mrr' => $this->analytics->getMonthlyRecurringRevenue(now())['mrr'],
        ];
    }

    /**
     * Suspend a tenant store (restricts access) and log the action.
     */
    public function suspendStore(Store $store, ?string $reason = null, ?User $actor = null): void
    {
        if ($store->is_internal || $store->slug === 'platform-hq') {
            throw new InvalidArgumentException('Toko internal platform tidak dapat ditangguhkan.');
        }

        $beforeStatus = $store->status;
        $settings = $store->settings ?? [];
        if ($reason) {
            $settings['suspension_reason'] = $reason;
            $settings['suspended_at'] = now()->toIso8601String();
        }

        $store->update([
            'status' => 'suspended',
            'settings' => $settings,
        ]);

        $this->logAction(
            actor: $actor,
            action: 'store.suspended',
            description: "Menangguhkan toko '{$store->name}'",
            targetType: 'store',
            targetId: $store->id,
            storeId: $store->id,
            reason: $reason,
            beforeState: ['status' => $beforeStatus],
            afterState: ['status' => 'suspended'],
        );
    }

    /**
     * Reactivate a suspended tenant store and log the action.
     */
    public function reactivateStore(Store $store, ?string $reason = null, ?User $actor = null): void
    {
        $beforeStatus = $store->status;
        $settings = $store->settings ?? [];
        unset($settings['suspension_reason']);
        $settings['reactivated_at'] = now()->toIso8601String();

        $store->update([
            'status' => 'active',
            'settings' => $settings,
        ]);

        $this->logAction(
            actor: $actor,
            action: 'store.reactivated',
            description: "Mengaktifkan kembali toko '{$store->name}'",
            targetType: 'store',
            targetId: $store->id,
            storeId: $store->id,
            reason: $reason,
            beforeState: ['status' => $beforeStatus],
            afterState: ['status' => 'active'],
        );
    }

    /**
     * Update internal Super Admin notes on a store.
     */
    public function updateStoreInternalNotes(Store $store, ?string $notes, ?User $actor = null): void
    {
        $beforeNotes = $store->internal_notes;
        $cleanNotes = $notes !== null && trim($notes) !== '' ? trim($notes) : null;

        $store->update(['internal_notes' => $cleanNotes]);

        $this->logAction(
            actor: $actor,
            action: 'store.note_updated',
            description: "Memperbarui catatan internal toko '{$store->name}'",
            targetType: 'store',
            targetId: $store->id,
            storeId: $store->id,
            beforeState: ['has_notes' => ! empty($beforeNotes)],
            afterState: ['has_notes' => ! empty($cleanNotes)],
        );
    }

    /**
     * Suspend a user account and revoke all active sessions.
     */
    public function suspendUser(User $target, string $reason, User $actor): void
    {
        if ($target->id === $actor->id) {
            throw new InvalidArgumentException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $beforeStatus = $target->status;

        DB::transaction(function () use ($target) {
            $target->forceFill([
                'status' => 'suspended',
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')->where('user_id', $target->id)->delete();
        });

        $this->logAction(
            actor: $actor,
            action: 'user.suspended',
            description: "Menonaktifkan akun '{$target->name}' ({$target->email})",
            targetType: 'user',
            targetId: $target->id,
            reason: $reason,
            beforeState: ['status' => $beforeStatus],
            afterState: ['status' => 'suspended'],
        );
    }

    /**
     * Reactivate a suspended user account.
     */
    public function reactivateUser(User $target, ?string $reason, User $actor): void
    {
        $beforeStatus = $target->status;

        $target->forceFill(['status' => 'active'])->save();

        $this->logAction(
            actor: $actor,
            action: 'user.reactivated',
            description: "Mengaktifkan kembali akun '{$target->name}' ({$target->email})",
            targetType: 'user',
            targetId: $target->id,
            reason: $reason,
            beforeState: ['status' => $beforeStatus],
            afterState: ['status' => 'active'],
        );
    }

    /**
     * Revoke all active sessions for a user.
     */
    public function revokeUserSessions(User $target, ?string $reason, User $actor): int
    {
        $deleted = DB::table('sessions')->where('user_id', $target->id)->delete();
        $target->forceFill(['remember_token' => Str::random(60)])->save();

        $this->logAction(
            actor: $actor,
            action: 'user.sessions_revoked',
            description: "Mencabut semua sesi aktif '{$target->name}' ({$target->email})",
            targetType: 'user',
            targetId: $target->id,
            reason: $reason,
            afterState: ['revoked_sessions_count' => $deleted],
        );

        return $deleted;
    }

    /**
     * Send a password reset link to the user's email and log the action.
     */
    public function sendPasswordResetLink(User $target, User $actor): string
    {
        $status = Password::broker()->sendResetLink(['email' => $target->email]);

        $this->logAction(
            actor: $actor,
            action: 'user.password_reset_sent',
            description: "Mengirim tautan reset password ke '{$target->email}'",
            targetType: 'user',
            targetId: $target->id,
            afterState: ['broker_status' => $status],
        );

        return $status;
    }
}
