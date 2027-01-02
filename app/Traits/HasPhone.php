<?php

namespace App\Traits;

use App\Services\IndonesianPhone;
use Illuminate\Database\Eloquent\Builder;

trait HasPhone
{
    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = IndonesianPhone::canonical($value) ?? $value;
    }

    public function getFormattedPhoneAttribute(): string
    {
        return IndonesianPhone::canonical($this->phone) ?? '';
    }

    public function getDisplayPhoneAttribute(): string
    {
        return IndonesianPhone::display($this->phone);
    }

    public function scopeOrWherePhoneMatches(Builder $query, string $term): void
    {
        $query->orWhere('phone', 'like', '%'.IndonesianPhone::national($term).'%');
    }
}
