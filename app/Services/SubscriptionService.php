<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Promo;
use App\Models\PromoRedemption;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    public function __construct(
        protected SuperAdminService $superAdminService
    ) {}

    /**
     * Create subscription invoice for a store to upgrade/renew a plan.
     */
    public function createInvoice(
        Store $store,
        Plan $plan,
        string $billingCycle = 'monthly',
        ?string $promoCode = null
    ): SubscriptionPayment {
        return DB::transaction(function () use ($store, $plan, $billingCycle, $promoCode) {
            $store = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
            $plan = Plan::lockForUpdate()->findOrFail($plan->id);
            if ($plan->slug === 'free' || ! $plan->is_active || ! in_array($billingCycle, ['monthly', 'yearly'], true)) {
                throw new \InvalidArgumentException('Paket atau siklus tagihan tidak tersedia.');
            }
            $baseAmount = $billingCycle === 'yearly'
                ? (float) $plan->price_yearly
                : (float) $plan->price_monthly;

            $discountAmount = 0.0;
            $promo = null;

            if ($promoCode !== null && trim($promoCode) !== '') {
                $normalizedCode = strtoupper(trim($promoCode));
                $promo = Promo::where('code', $normalizedCode)->lockForUpdate()->first();

                if (! $promo || ! $promo->isCurrentlyValid($plan->slug)) {
                    throw new Exception('Kode promo tidak valid, sudah kedaluwarsa, atau kuota telah habis.');
                }

                $discountAmount = $promo->calculateDiscount($baseAmount);
            }

            $finalAmount = round(max(0.0, $baseAmount - $discountAmount));

            if ($finalAmount <= 0) {
                throw new Exception('Total tagihan Midtrans harus lebih dari Rp 0.');
            }

            $currentSubscription = Subscription::where('store_id', $store->id)
                ->latest('id')
                ->first();

            SubscriptionPayment::withoutGlobalScopes()
                ->where('store_id', $store->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'reconcile_at' => now(),
                    'rejected_reason' => 'Digantikan oleh invoice baru',
                ]);

            $invoice = SubscriptionPayment::create([
                'store_id' => $store->id,
                'subscription_id' => $currentSubscription?->id,
                'plan_id' => $plan->id,
                'plan_name_snapshot' => $plan->name,
                'promo_id' => $promo?->id,
                'amount' => $finalAmount,
                'discount_amount' => $discountAmount,
                'billing_cycle' => $billingCycle,
                'payment_method' => 'midtrans',
                'gateway_name' => 'midtrans',
                'status' => 'pending',
                'due_at' => now()->addDays(3),
                'notes' => "Langganan Paket {$plan->name} ({$billingCycle})".($promo ? " · Promo {$promo->code}" : ''),
            ]);

            if ($promo) {
                $promo->increment('used_count');
                PromoRedemption::create([
                    'promo_id' => $promo->id,
                    'store_id' => $store->id,
                    'invoice_id' => $invoice->id,
                    'discount_amount' => $discountAmount,
                    'redeemed_at' => now(),
                ]);

                if ($promo->bonus_trial_days > 0) {
                    $baseTrial = ($store->trial_ends_at && $store->trial_ends_at->isFuture())
                        ? $store->trial_ends_at->copy()
                        : now();
                    $store->update(['trial_ends_at' => $baseTrial->addDays($promo->bonus_trial_days)]);
                }
            }

            return $invoice;
        });
    }

    /**
     * Confirm payment approval (by admin or gateway webhook) and activate subscription.
     * Preserves remaining active period when renewing the same plan.
     */
    public function confirmPayment(SubscriptionPayment $invoice, ?User $verifier = null): Subscription
    {
        if ($invoice->status === 'paid') {
            throw new Exception('Invoice ini sudah pernah dibayar.');
        }

        return DB::transaction(function () use ($invoice, $verifier) {
            $store = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->store_id);
            $invoice = SubscriptionPayment::withoutGlobalScopes()
                ->where('store_id', $invoice->store_id)
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($invoice->status !== 'pending') {
                throw new Exception('Invoice ini sudah pernah diproses.');
            }

            $plan = Plan::findOrFail($invoice->plan_id);

            $now = now();
            $isSamePlanWithRemaining = $store->plan === $plan->slug
                && $store->subscription_ends_at !== null
                && $store->subscription_ends_at->isFuture();

            $baseDate = $isSamePlanWithRemaining ? $store->subscription_ends_at->copy() : $now->copy();
            $endsAt = $invoice->billing_cycle === 'yearly'
                ? $baseDate->copy()->addYearNoOverflow()
                : $baseDate->copy()->addMonthNoOverflow();

            Subscription::withoutGlobalScopes()
                ->where('store_id', $store->id)
                ->whereIn('status', ['active', 'trial'])
                ->update(['status' => 'expired']);

            $subscription = Subscription::create([
                'store_id' => $store->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $endsAt,
            ]);

            $invoice->update([
                'status' => 'paid',
                'paid_at' => $now,
                'subscription_id' => $subscription->id,
                'period_starts_at' => $baseDate,
                'period_ends_at' => $endsAt,
                'verified_by' => $verifier?->id,
                'verified_at' => $verifier ? $now : null,
            ]);

            $store->update([
                'plan' => $plan->slug,
                'subscription_ends_at' => $endsAt,
            ]);

            SubscriptionPayment::withoutGlobalScopes()
                ->where('store_id', $store->id)
                ->where('id', '!=', $invoice->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'reconcile_at' => now(),
                    'rejected_reason' => 'Dibatalkan otomatis karena invoice lain telah dibayar',
                ]);

            if ($verifier) {
                $this->superAdminService->logAction(
                    actor: $verifier,
                    action: 'payment.verified',
                    description: "Memverifikasi pembayaran invoice {$invoice->invoice_number} untuk '{$store->name}'",
                    targetType: 'invoice',
                    targetId: $invoice->id,
                    storeId: $store->id,
                    afterState: [
                        'invoice_number' => $invoice->invoice_number,
                        'amount' => (float) $invoice->amount,
                        'status' => 'paid',
                        'ends_at' => $endsAt->toIso8601String(),
                    ],
                );
            }

            return $subscription;
        });
    }

    /**
     * Cancel a pending invoice.
     */
    public function cancelInvoice(SubscriptionPayment $invoice, string $reason, User $actor): void
    {
        DB::transaction(function () use ($invoice, $reason, $actor) {
            $locked = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'pending') {
                throw new Exception('Hanya invoice berstatus pending yang dapat dibatalkan.');
            }

            $locked->update([
                'status' => 'cancelled',
                'reconcile_at' => now(),
                'rejected_reason' => $reason,
            ]);

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'invoice.cancelled',
                description: "Membatalkan invoice {$locked->invoice_number}",
                targetType: 'invoice',
                targetId: $locked->id,
                storeId: $locked->store_id,
                reason: $reason,
                beforeState: ['status' => 'pending'],
                afterState: ['status' => 'cancelled'],
            );
        });
    }

    /**
     * Mark a pending invoice as expired.
     */
    public function expireInvoice(SubscriptionPayment $invoice, ?User $actor = null): void
    {
        DB::transaction(function () use ($invoice, $actor) {
            $locked = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'pending') {
                throw new Exception('Hanya invoice berstatus pending yang dapat ditandai kedaluwarsa.');
            }

            $locked->update(['status' => 'expired', 'reconcile_at' => now()]);

            if ($actor) {
                $this->superAdminService->logAction(
                    actor: $actor,
                    action: 'invoice.expired',
                    description: "Menandai invoice {$locked->invoice_number} sebagai kedaluwarsa",
                    targetType: 'invoice',
                    targetId: $locked->id,
                    storeId: $locked->store_id,
                    beforeState: ['status' => 'pending'],
                    afterState: ['status' => 'expired'],
                );
            }
        });
    }

    /**
     * Refund a paid invoice atomically and record refund details.
     */
    public function refundPayment(
        SubscriptionPayment $invoice,
        float $amount,
        string $reason,
        ?string $reference,
        User $actor
    ): void {
        DB::transaction(function () use ($invoice, $amount, $reason, $reference, $actor) {
            $locked = SubscriptionPayment::withoutGlobalScopes()->lockForUpdate()->findOrFail($invoice->id);
            if ($locked->status !== 'paid') {
                throw new Exception('Hanya invoice berstatus paid yang dapat di-refund.');
            }

            if ($locked->gateway_name === 'midtrans' && $locked->gateway_reference) {
                throw new Exception('Proses refund di Midtrans lalu sinkronkan status pembayaran.');
            }

            if ($amount <= 0 || $amount > (float) $locked->amount) {
                throw new Exception('Nominal refund harus lebih dari 0 dan tidak melebihi nilai invoice.');
            }

            $locked->update([
                'status' => 'refunded',
                'refunded_amount' => $amount,
                'refund_reason' => $reason,
                'refund_reference' => $reference ?: null,
                'refunded_at' => now(),
            ]);

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'payment.refunded',
                description: "Memproses refund invoice {$locked->invoice_number} sebesar Rp ".number_format($amount, 0, ',', '.'),
                targetType: 'invoice',
                targetId: $locked->id,
                storeId: $locked->store_id,
                reason: $reason,
                beforeState: ['status' => 'paid'],
                afterState: [
                    'status' => 'refunded',
                    'refunded_amount' => $amount,
                    'refund_reference' => $reference,
                ],
            );
        });
    }

    public static function commercialRefunds(): Builder
    {
        $payments = SubscriptionPayment::withoutGlobalScopes()
            ->whereHas('store', fn ($query) => $query->withoutGlobalScopes()->commercial())
            ->where('status', 'refunded');

        return $payments->leftJoin('midtrans_events as refunds', function (JoinClause $join): void {
            $join->on('refunds.payment_id', '=', 'subscription_payments.id')->where('refunds.refund_delta', '>', 0);
        });
    }

    /**
     * Calculate verified gross, refund, and net revenue for a given month (default current month),
     * excluding internal platform stores.
     *
     * @return array{gross: float, refunds: float, net: float, paid_count: int, refunded_count: int}
     */
    public function getMonthlyRevenueSummary(?int $year = null, ?int $month = null): array
    {
        $targetDate = now()->setDate($year ?? now()->year, $month ?? now()->month, 1);
        $start = $targetDate->copy()->startOfMonth();
        $end = $targetDate->copy()->endOfMonth();

        $paidQuery = SubscriptionPayment::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->whereIn('status', ['paid', 'refunded'])
            ->whereBetween('paid_at', [$start, $end]);

        $refundQuery = self::commercialRefunds()
            ->whereBetween(DB::raw('coalesce(refunds.created_at, refunded_at)'), [$start, $end]);

        $gross = (float) (clone $paidQuery)->sum('amount');
        $paidCount = (clone $paidQuery)->count();
        $refunds = (float) (clone $refundQuery)->sum(DB::raw('coalesce(refunds.refund_delta, refunded_amount)'));
        $refundedCount = (clone $refundQuery)->distinct()->count('subscription_payments.id');

        return [
            'gross' => $gross,
            'refunds' => $refunds,
            'net' => max(0.0, $gross - $refunds),
            'paid_count' => $paidCount,
            'refunded_count' => $refundedCount,
        ];
    }

    /**
     * Manually activate or renew a store subscription by Super Admin.
     */
    public function activateOrRenewManually(
        Store $store,
        Plan $plan,
        string $billingCycle = 'monthly',
        ?int $customDays = null,
        ?string $reason = null,
        ?User $actor = null
    ): Subscription {
        return DB::transaction(function () use ($store, $plan, $billingCycle, $customDays, $reason, $actor) {
            $lockedStore = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
            $beforeState = [
                'plan' => $lockedStore->plan,
                'subscription_ends_at' => $lockedStore->subscription_ends_at?->toIso8601String(),
            ];

            $now = now();
            $isSamePlanWithRemaining = $lockedStore->plan === $plan->slug
                && $lockedStore->subscription_ends_at !== null
                && $lockedStore->subscription_ends_at->isFuture();

            $baseDate = $isSamePlanWithRemaining ? $lockedStore->subscription_ends_at->copy() : $now->copy();

            if ($customDays !== null && $customDays > 0) {
                $endsAt = $baseDate->copy()->addDays($customDays);
            } else {
                $endsAt = $billingCycle === 'yearly'
                    ? $baseDate->copy()->addYearNoOverflow()
                    : $baseDate->copy()->addMonthNoOverflow();
            }

            Subscription::withoutGlobalScopes()
                ->where('store_id', $lockedStore->id)
                ->whereIn('status', ['active', 'trial'])
                ->update(['status' => 'expired']);

            $subscription = Subscription::create([
                'store_id' => $lockedStore->id,
                'plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => $now,
                'ends_at' => $endsAt,
            ]);

            $lockedStore->update([
                'plan' => $plan->slug,
                'subscription_ends_at' => $endsAt,
            ]);

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'subscription.activated',
                description: "Mengaktifkan/memperpanjang langganan '{$lockedStore->name}' ke paket {$plan->name}",
                targetType: 'store',
                targetId: $lockedStore->id,
                storeId: $lockedStore->id,
                reason: $reason,
                beforeState: $beforeState,
                afterState: [
                    'plan' => $plan->slug,
                    'subscription_ends_at' => $endsAt->toIso8601String(),
                ],
            );

            return $subscription;
        });
    }

    /**
     * Change a store's plan without deleting historical data or losing active period.
     */
    public function changePlan(Store $store, Plan $newPlan, ?string $reason = null, ?User $actor = null): void
    {
        DB::transaction(function () use ($store, $newPlan, $reason, $actor) {
            $lockedStore = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
            $beforePlan = $lockedStore->plan;

            $lockedStore->update(['plan' => $newPlan->slug]);

            $activeSub = Subscription::withoutGlobalScopes()
                ->where('store_id', $lockedStore->id)
                ->whereIn('status', ['active', 'trial'])
                ->latest('id')
                ->first();

            if ($activeSub) {
                $activeSub->update(['plan_id' => $newPlan->id]);
            }

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'subscription.plan_changed',
                description: "Mengubah paket toko '{$lockedStore->name}' dari {$beforePlan} ke {$newPlan->slug}",
                targetType: 'store',
                targetId: $lockedStore->id,
                storeId: $lockedStore->id,
                reason: $reason,
                beforeState: ['plan' => $beforePlan],
                afterState: ['plan' => $newPlan->slug],
            );
        });
    }

    /**
     * Extend trial or subscription end date by a number of days.
     */
    public function extendActivePeriod(
        Store $store,
        int $days,
        string $target = 'subscription',
        ?string $reason = null,
        ?User $actor = null
    ): void {
        if ($days <= 0) {
            throw new Exception('Tambahan hari harus lebih dari 0.');
        }

        DB::transaction(function () use ($store, $days, $target, $reason, $actor) {
            $lockedStore = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);
            $column = $target === 'trial' ? 'trial_ends_at' : 'subscription_ends_at';
            $currentEnd = $lockedStore->{$column};
            $base = ($currentEnd && $currentEnd->isFuture()) ? $currentEnd->copy() : now();
            $newEnd = $base->addDays($days);

            $lockedStore->update([$column => $newEnd]);

            $latestSub = Subscription::withoutGlobalScopes()
                ->where('store_id', $lockedStore->id)
                ->latest('id')
                ->first();

            if ($latestSub && $target === 'subscription' && in_array($latestSub->status, ['active', 'expired'], true)) {
                $latestSub->update([
                    'status' => 'active',
                    'ends_at' => $newEnd,
                ]);
            }

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'subscription.extended',
                description: "Menambah {$days} hari masa {$target} untuk '{$lockedStore->name}'",
                targetType: 'store',
                targetId: $lockedStore->id,
                storeId: $lockedStore->id,
                reason: $reason,
                beforeState: [$column => $currentEnd?->toIso8601String()],
                afterState: [$column => $newEnd->toIso8601String()],
            );
        });
    }

    /**
     * Cancel an active subscription for a store.
     */
    public function cancelSubscription(Store $store, ?string $reason = null, ?User $actor = null): void
    {
        DB::transaction(function () use ($store, $reason, $actor) {
            $lockedStore = Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($store->id);

            $activeSub = Subscription::withoutGlobalScopes()
                ->where('store_id', $lockedStore->id)
                ->whereIn('status', ['active', 'trial'])
                ->latest('id')
                ->first();

            $beforeStatus = $activeSub?->status ?? 'none';

            if ($activeSub) {
                $activeSub->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);
            }

            $this->superAdminService->logAction(
                actor: $actor,
                action: 'subscription.cancelled',
                description: "Membatalkan langganan aktif toko '{$lockedStore->name}'",
                targetType: 'store',
                targetId: $lockedStore->id,
                storeId: $lockedStore->id,
                reason: $reason,
                beforeState: ['subscription_status' => $beforeStatus],
                afterState: ['subscription_status' => 'cancelled'],
            );
        });
    }

    /**
     * Handle idempotent payment gateway webhook callback.
     */
    public function handleGatewayCallback(
        string $gateway,
        string $invoiceNumber,
        string $reference,
        string $eventStatus,
        float $paidAmount
    ): ?Subscription {
        return DB::transaction(function () use ($gateway, $invoiceNumber, $reference, $eventStatus, $paidAmount) {
            $storeId = SubscriptionPayment::withoutGlobalScopes()->where('invoice_number', $invoiceNumber)->firstOrFail()->store_id;
            Store::withoutGlobalScopes()->lockForUpdate()->findOrFail($storeId);
            $invoice = SubscriptionPayment::withoutGlobalScopes()
                ->where('invoice_number', $invoiceNumber)
                ->lockForUpdate()
                ->firstOrFail();

            if ($invoice->status === 'paid' && $eventStatus === 'paid') {
                return $invoice->subscription;
            }

            if ($invoice->status !== 'pending') {
                return $invoice->subscription;
            }

            if ($eventStatus === 'paid') {
                if ($paidAmount !== (float) $invoice->amount) {
                    throw new Exception('Nominal pembayaran gateway tidak sesuai tagihan invoice.');
                }

                $invoice->update([
                    'payment_method' => 'midtrans',
                    'gateway_name' => $gateway,
                    'gateway_reference' => $reference,
                ]);

                return $this->confirmPayment($invoice);
            }

            $newStatus = in_array($eventStatus, ['expired', 'cancelled'], true) ? $eventStatus : 'failed';
            $invoice->update([
                'status' => $newStatus,
                'gateway_name' => $gateway,
                'gateway_reference' => $reference,
            ]);

            return null;
        });
    }

    /**
     * Get maximum allowed technicians for the store based on active plan.
     */
    public function getMaxTechnicians(Store $store): int
    {
        return $store->getTechnicianLimit();
    }

    /**
     * Get maximum monthly service orders allowed for the store (null = unlimited).
     */
    public function getMaxMonthlyOrders(Store $store): ?int
    {
        return $store->getMonthlyOrderLimit();
    }
}
