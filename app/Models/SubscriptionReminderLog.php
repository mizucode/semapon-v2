<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionReminderLog extends Model
{
    use HasUlids;

    protected $fillable = [
        'store_id',
        'reminder_type',
        'target_date',
        'channel',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
