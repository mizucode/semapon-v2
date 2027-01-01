<?php

namespace App\Traits\Livewire\Concerns;

use App\Models\Store;
use App\Services\PlanAccess;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

trait ChecksPlanAccess
{
    protected function notifyPlanLimit(string $feature, ?int $limit = null): void
    {
        $this->dispatch('plan-limit', feature: $feature, limit: $limit);
    }

    protected function requirePlanAccess(bool $allowed, string $feature, ?int $limit = null, ?string $field = null): void
    {
        if (! $allowed) {
            $this->notifyPlanLimit($feature, $limit);
            throw ValidationException::withMessages([$field ?? $feature => 'Batas paket toko.']);
        }
    }

    protected function checkQuota(Store $store, string $key, int $total): void
    {
        $limit = PlanAccess::forStore($store)[$key];
        $this->requirePlanAccess($limit === null || $total <= $limit, $key, $limit);
    }

    protected function applyReportRange(Store $store): bool
    {
        $valid = validator(['from' => $this->startDate, 'to' => $this->endDate], [
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d',
        ])->passes();
        $start = $valid ? CarbonImmutable::parse(min($this->startDate, $this->endDate)) : today()->startOfMonth()->toImmutable();
        $end = $valid ? CarbonImmutable::parse(max($this->startDate, $this->endDate)) : today()->toImmutable();
        $days = PlanAccess::forStore($store)['report_days'];
        $limited = $days !== null && $start->diffInDays($end) >= $days;
        if ($valid && ! $limited) {
            return true;
        }
        $this->startDate = ($limited ? $end->subDays($days - 1) : $start)->toDateString();
        $this->endDate = $end->toDateString();
        if ($limited) {
            $this->notifyPlanLimit('report_days', $days);
        }

        return $valid && ! $limited;
    }

    protected function lockStore(): Store
    {
        return Store::lockForUpdate()->findOrFail(app(TenantContext::class)->getStoreId());
    }
}
