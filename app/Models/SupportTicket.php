<?php

namespace App\Models;

use App\Services\DocumentSequence;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SupportTicket extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $fillable = [
        'ticket_number',
        'store_id',
        'user_id',
        'category',
        'priority',
        'status',
        'subject',
        'last_replied_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'last_replied_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SupportTicket $ticket): void {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = app(DocumentSequence::class)->next('TKT-'.now()->format('Ym').'-');
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id')->orderBy('created_at');
    }
}
