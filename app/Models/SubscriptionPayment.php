<?php

namespace App\Models;

use App\Services\DocumentSequence;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPayment extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $hidden = ['snap_token'];

    protected $fillable = [
        'store_id',
        'subscription_id',
        'plan_id',
        'plan_name_snapshot',
        'promo_id',
        'invoice_number',
        'amount',
        'discount_amount',
        'billing_cycle',
        'payment_method',
        'gateway_name',
        'gateway_reference',
        'status',
        'proof_image',
        'paid_at',
        'due_at',
        'reconcile_at',
        'period_starts_at',
        'period_ends_at',
        'verified_by',
        'verified_at',
        'rejected_reason',
        'refunded_amount',
        'refund_reason',
        'refund_reference',
        'refunded_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'snap_token' => 'encrypted',
            'amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'refunded_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'due_at' => 'datetime',
            'period_starts_at' => 'datetime',
            'period_ends_at' => 'datetime',
            'verified_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SubscriptionPayment $invoice): void {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = app(DocumentSequence::class)->next('INV-'.now()->format('Ym').'-');
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
