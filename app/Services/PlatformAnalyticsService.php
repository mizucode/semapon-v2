<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Store;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PlatformAnalyticsService
{
    /**
     * Compute SaaS platform analytics excluding internal stores.
     * Returns null for ratios whose denominator is zero.
     *
     * @return array<string, mixed>
     */
    public function getAnalytics(): array
    {
        $now = now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $plans = Plan::all()->keyBy('slug');

        ['mrr' => $mrr, 'paid_stores_count' => $paidStoresCount] = $this->getMonthlyRecurringRevenue($now);
        $arr = $mrr * 12;
        $arpu = $paidStoresCount > 0 ? ($mrr / $paidStoresCount) : null;

        // Paid stores at start of month (stores that had an active subscription covering monthStart)
        $paidAtStartIds = Subscription::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->where('starts_at', '<', $monthStart)
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', $monthStart))
            ->whereIn('status', ['active', 'expired', 'cancelled'])
            ->pluck('store_id')
            ->unique();

        $paidAtStartCount = $paidAtStartIds->count();
        $churnedCount = $paidAtStartCount > 0
            ? Store::withoutGlobalScopes()
                ->whereIn('id', $paidAtStartIds)
                ->where(function ($q) use ($now) {
                    $q->where('status', 'suspended')
                        ->orWhere(function ($eq) use ($now) {
                            $eq->whereNotNull('subscription_ends_at')->where('subscription_ends_at', '<', $now);
                        });
                })
                ->count()
            : 0;

        $churnRate = $paidAtStartCount > 0 ? round(($churnedCount / $paidAtStartCount) * 100, 1) : null;
        $growthRate = $paidAtStartCount > 0
            ? round((($paidStoresCount - $paidAtStartCount) / $paidAtStartCount) * 100, 1)
            : null;

        // Trial conversion (commercial stores created in last 30 days)
        $cohortStores = Store::withoutGlobalScopes()
            ->commercial()
            ->where('created_at', '>=', $now->copy()->subDays(30))
            ->pluck('id');
        $cohortCount = $cohortStores->count();
        $convertedCount = $cohortCount > 0
            ? SubscriptionPayment::withoutGlobalScopes()
                ->whereIn('store_id', $cohortStores)
                ->where('status', 'paid')
                ->distinct('store_id')
                ->count('store_id')
            : 0;
        $trialConversionRate = $cohortCount > 0 ? round(($convertedCount / $cohortCount) * 100, 1) : null;

        // Renewal rate (subscriptions due this month)
        $dueThisMonth = Subscription::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial())
            ->whereBetween('ends_at', [$monthStart, $monthEnd]);
        $dueCount = (clone $dueThisMonth)->count();
        $renewedCount = $dueThisMonth->whereExists(function ($query) use ($monthEnd) {
            $query->selectRaw('1')->from('subscription_payments as renewal')
                ->whereColumn('renewal.store_id', 'subscriptions.store_id')
                ->whereColumn('renewal.plan_id', 'subscriptions.plan_id')
                ->whereColumn('renewal.subscription_id', '<>', 'subscriptions.id')
                ->where('renewal.status', 'paid')
                ->whereColumn('renewal.period_starts_at', '>=', 'subscriptions.ends_at')
                ->where('renewal.period_starts_at', '<=', $monthEnd);
        })->count();
        $renewalRate = $dueCount > 0 ? round(($renewedCount / $dueCount) * 100, 1) : null;

        // Plan distribution across commercial stores
        $totalCommercial = Store::withoutGlobalScopes()->commercial()->count();
        $countsByPlan = Store::withoutGlobalScopes()
            ->commercial()
            ->selectRaw('plan, COUNT(*) as total')
            ->groupBy('plan')
            ->pluck('total', 'plan');

        $planDistribution = [];
        foreach ($plans as $slug => $plan) {
            $count = (int) ($countsByPlan[$slug] ?? 0);
            $planDistribution[] = [
                'name' => $plan->name,
                'slug' => $slug,
                'count' => $count,
                'percentage' => $totalCommercial > 0 ? round(($count / $totalCommercial) * 100, 1) : 0.0,
            ];
        }

        // 12-month trend
        $trend = [];
        $rangeStart = $monthStart->copy()->subMonthsNoOverflow(11);
        $monthly = function (Builder $query, string $column, string $aggregate) use ($rangeStart, $monthEnd): Collection {
            $month = match ($query->getConnection()->getDriverName()) {
                'pgsql' => "to_char({$column}, 'YYYY-MM')",
                'sqlsrv' => "convert(char(7), {$column}, 126)",
                default => "substr({$column}, 1, 7)",
            };

            return $query->whereBetween(DB::raw($column), [$rangeStart, $monthEnd])
                ->selectRaw("{$month} as month_key, {$aggregate} as total")
                ->groupByRaw($month)->pluck('total', 'month_key');
        };
        $commercialPayments = SubscriptionPayment::withoutGlobalScopes()
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial());
        $newStores = $monthly(Store::withoutGlobalScopes()->commercial(), 'created_at', 'count(*)');
        $gross = $monthly((clone $commercialPayments)->whereIn('status', ['paid', 'refunded']), 'paid_at', 'sum(amount)');
        $refunds = $monthly(SubscriptionService::commercialRefunds(), 'coalesce(refunds.created_at, refunded_at)', 'sum(coalesce(refunds.refund_delta, refunded_amount))');
        for ($i = 11; $i >= 0; $i--) {
            $target = $now->copy()->subMonthsNoOverflow($i);
            $key = $target->format('Y-m');
            $trend[] = [
                'label' => $target->translatedFormat('M Y'),
                'new_stores' => (int) ($newStores[$key] ?? 0),
                'net_revenue' => max(0.0, (float) ($gross[$key] ?? 0) - (float) ($refunds[$key] ?? 0)),
            ];
        }

        return [
            'mrr' => $mrr,
            'arr' => $arr,
            'arpu' => $arpu,
            'paid_stores_count' => $paidStoresCount,
            'churn_rate' => $churnRate,
            'trial_conversion_rate' => $trialConversionRate,
            'renewal_rate' => $renewalRate,
            'growth_rate' => $growthRate,
            'plan_distribution' => $planDistribution,
            'trend_12m' => $trend,
        ];
    }

    /**
     * @return array{mrr: float, paid_stores_count: int}
     */
    public function getMonthlyRecurringRevenue(\DateTimeInterface $now): array
    {
        // Active paid subscriptions (non-internal, non-trial)
        $activePaidSubs = Subscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereHas('store', fn ($q) => $q->withoutGlobalScopes()->commercial()->where('status', 'active'))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', $now))
            ->select('store_id');
        $payments = SubscriptionPayment::withoutGlobalScopes()
            ->whereIn('store_id', $activePaidSubs)
            ->whereIn('status', ['paid', 'refunded'])
            ->where(function (Builder $period) use ($now) {
                $period->where(fn (Builder $dated) => $dated->where('period_starts_at', '<=', $now)->where('period_ends_at', '>', $now))
                    ->orWhere(fn (Builder $legacy) => $legacy->whereNull('period_starts_at')->whereNull('period_ends_at')
                        ->whereHas('subscription', fn (Builder $subscription) => $subscription->withoutGlobalScopes()->where('status', 'active')
                            ->where('starts_at', '<=', $now)->where(fn (Builder $end) => $end->whereNull('ends_at')->orWhere('ends_at', '>', $now))));
            })
            ->orderByDesc('period_starts_at')->orderByDesc('id')->get()->unique('store_id');
        $mrr = 0.0;
        $paidStoresCount = 0;
        foreach ($payments as $payment) {
            $net = (float) $payment->amount - (float) $payment->refunded_amount;
            if ($net > 0) {
                $mrr += $net / ($payment->billing_cycle === 'yearly' ? 12 : 1);
                $paidStoresCount++;
            }
        }

        return ['mrr' => $mrr, 'paid_stores_count' => $paidStoresCount];
    }
}
