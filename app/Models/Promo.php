<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Promo extends Model
{
    use HasUlids;

    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'max_discount',
        'bonus_trial_days',
        'usage_limit',
        'used_count',
        'target_plan_slug',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'bonus_trial_days' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(PromoRedemption::class, 'promo_id');
    }

    public function isCurrentlyValid(?string $planSlug = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        if ($this->target_plan_slug !== null && $planSlug !== null && $this->target_plan_slug !== $planSlug) {
            return false;
        }

        return true;
    }

    public function calculateDiscount(float $baseAmount): float
    {
        if ($baseAmount <= 0) {
            return 0.0;
        }

        if ($this->discount_type === 'fixed') {
            return min($baseAmount, (float) $this->discount_value);
        }

        $discount = round($baseAmount * ((float) $this->discount_value / 100), 2);
        if ($this->max_discount !== null) {
            $discount = min($discount, (float) $this->max_discount);
        }

        return min($baseAmount, $discount);
    }
}
