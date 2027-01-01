<?php

namespace App\Models;

use App\Services\DocumentSequence;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use BelongsToTenant;
    use HasUlids;

    protected $fillable = [
        'store_id',
        'service_order_id',
        'customer_id',
        'user_id',
        'payment_number',
        'amount',
        'type',
        'payment_method',
        'reference_number',
        'proof_path',
        'additional_proofs',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'additional_proofs' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment): void {
            if (empty($payment->payment_number)) {
                $payment->payment_number = app(DocumentSequence::class)->next('PAY-'.now()->format('Ym').'-', $payment->store_id);
            }
        });
    }

    /** @return list<string> */
    public function proofPaths(): array
    {
        return array_values(array_filter([$this->proof_path, ...($this->additional_proofs ?? [])]));
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function serviceOrder(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
