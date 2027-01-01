<?php

namespace App\Models;

use App\Services\InventoryService;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Fillable([
    'store_id',
    'customer_id',
    'customer_device_id',
    'order_number',
    'tracking_token',
    'status',
    'complaints',
    'physical_condition',
    'photos',
    'accessories_included',
    'passcode',
    'is_cost_undetermined',
    'estimated_cost',
    'total_cost',
    'down_payment',
    'paid_amount',
    'payment_status',
    'technician_id',
    'created_by',
    'estimated_completion_at',
    'customer_approved_at',
    'completed_at',
    'picked_up_at',
    'warranty_ends_at',
])]
class ServiceOrder extends Model
{
    use BelongsToTenant, HasFactory, HasUlids;

    protected function casts(): array
    {
        return [
            'physical_condition' => 'array',
            'photos' => 'array',
            'is_cost_undetermined' => 'boolean',
            'estimated_cost' => 'decimal:2',
            'total_cost' => 'decimal:2',
            'down_payment' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'estimated_completion_at' => 'datetime',
            'customer_approved_at' => 'datetime',
            'completed_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'warranty_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn (ServiceOrder $order) => $order->invalidateStatistics());
        static::updated(function (ServiceOrder $order): void {
            if ($order->wasChanged(['status', 'technician_id', 'store_id', 'created_at', 'completed_at'])) {
                $order->invalidateStatistics();
            }
        });
        static::deleted(fn (ServiceOrder $order) => $order->invalidateStatistics());

        static::creating(function (ServiceOrder $order) {
            if (empty($order->tracking_token)) {
                $order->tracking_token = bin2hex(random_bytes(32));
            }

            if (empty($order->order_number)) {
                $order->order_number = static::generateOrderNumber();
            }
        });

        static::created(function (ServiceOrder $order) {
            if (! empty($order->tracking_token)) {
                ServiceTrackingToken::create([
                    'store_id' => $order->store_id,
                    'service_order_id' => $order->id,
                    'token_hash' => hash('sha256', $order->tracking_token),
                    'expires_at' => now()->addDays(90),
                ]);
            }
        });
    }

    private function invalidateStatistics(): void
    {
        $stores = array_unique(array_filter([$this->store_id, $this->getOriginal('store_id')]));
        DB::afterCommit(static function () use ($stores): void {
            foreach ($stores as $storeId) {
                Cache::forget("order-stats-version:{$storeId}");
            }
        });
    }

    public static function orderListQuery(string $storeId, ?string $technicianId): Builder
    {
        return static::where('store_id', $storeId)
            ->when($technicianId !== null, fn (Builder $query) => $query->where('technician_id', $technicianId));
    }

    /** @return array{total_active: int, waiting_pickup: int, completed_today: int, total_month: int, completed_growth: float, month_growth: float} */
    public static function cachedStatistics(string $storeId, ?string $technicianId): array
    {
        $today = today();
        $calculate = static function () use ($storeId, $technicianId, $today): array {
            $month = $today->copy()->startOfMonth();
            $counts = static::orderListQuery($storeId, $technicianId)->selectRaw("
                COUNT(CASE WHEN status IN ('received','diagnosing','waiting_approval','in_progress','waiting_parts','testing','pending') THEN 1 END) AS active_count,
                COUNT(CASE WHEN status = 'ready_for_pickup' THEN 1 END) AS pickup_count,
                COUNT(CASE WHEN status = 'completed' AND completed_at >= ? AND completed_at < ? THEN 1 END) AS completed_count,
                COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS month_count,
                COUNT(CASE WHEN status = 'completed' AND completed_at >= ? AND completed_at < ? THEN 1 END) AS yesterday_count,
                COUNT(CASE WHEN created_at >= ? AND created_at < ? THEN 1 END) AS previous_month_count
            ", [$today, $today->copy()->addDay(), $month, $month->copy()->addMonth(), $today->copy()->subDay(), $today, $month->copy()->subMonth(), $month])->first();
            $growth = static fn (int $current, int $previous): float => $previous > 0
                ? round(($current - $previous) / $previous * 100, 1)
                : ($current > 0 ? 100.0 : 0.0);

            return [
                'total_active' => (int) $counts->active_count,
                'waiting_pickup' => (int) $counts->pickup_count,
                'completed_today' => (int) $counts->completed_count,
                'total_month' => (int) $counts->month_count,
                'completed_growth' => $growth($counts->completed_count, $counts->yesterday_count),
                'month_growth' => $growth($counts->month_count, $counts->previous_month_count),
            ];
        };
        if (DB::transactionLevel() > 0) {
            return $calculate();
        }

        $version = Cache::remember("order-stats-version:{$storeId}", 300, static fn (): string => (string) Str::ulid());
        $key = implode(':', ['order-stats', $storeId, $technicianId ?? 'all', $today->toDateString(), $version]);

        return Cache::remember($key, 30, $calculate);
    }

    /**
     * Generate unique human-safe order number: ORD-YYMMDD-XXXXXXXX (Base32 safe without 0, O, 1, I).
     */
    public static function generateOrderNumber(): string
    {
        $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $charLength = strlen($chars);
        $datePrefix = 'ORD-'.date('ymd').'-';

        do {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= $chars[random_int(0, $charLength - 1)];
            }
            $orderNumber = $datePrefix.$suffix;
        } while (static::withoutGlobalScopes()->where('order_number', $orderNumber)->exists());

        return $orderNumber;
    }

    public function documentUrl(string $path, bool $publicTracking = false): string
    {
        $parameters = ['order' => $this->id, 'digest' => hash('sha256', $path)];

        return $publicTracking
            ? URL::temporarySignedRoute('documents.order', now()->addMinutes(15), $parameters)
            : route('documents.order', $parameters);
    }

    public function trackingTokens(): HasMany
    {
        return $this->hasMany(ServiceTrackingToken::class, 'service_order_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(CustomerDevice::class, 'customer_device_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ServiceOrderItem::class, 'service_order_id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(ServiceOrderPart::class, 'service_order_id');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(ServiceOrderDiagnosis::class, 'service_order_id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ServiceOrderHistory::class, 'service_order_id')->latest();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'service_order_id')->latest();
    }

    public function getRemainingBalanceAttribute(): float
    {
        return max(0.0, round((float) $this->total_cost - (float) $this->paid_amount, 2));
    }

    public function getOverpaidAmountAttribute(): float
    {
        if ((float) $this->total_cost <= 0) {
            return 0.0;
        }

        return max(0.0, round((float) $this->paid_amount - (float) $this->total_cost, 2));
    }

    public function getComplaintAttribute(): ?string
    {
        return $this->complaints;
    }

    public function getAccessoriesBroughtAttribute(): ?string
    {
        return $this->accessories_included;
    }

    public function getSecurityCodeAttribute(): ?string
    {
        return $this->passcode ?? $this->device?->security_code;
    }

    public function updateStatus(string $newStatus, ?string $notes = null, ?string $userId = null): void
    {
        DB::transaction(function () use ($newStatus, $notes, $userId): void {
            $order = $this->lockedForUpdate();
            if ($order->status !== $newStatus && $order->status !== $this->status) {
                throw ValidationException::withMessages(['new_status' => 'Status telah berubah. Muat ulang order terlebih dahulu.']);
            }
            if ($order->status !== $newStatus) {
                $order->applyStatus($newStatus, $notes, $userId);
            }
            $this->setRawAttributes($order->getAttributes(), true);
            $this->unsetRelations();
        }, 3);
    }

    public function lockedForUpdate(): self
    {
        return self::where('store_id', $this->store_id)->lockForUpdate()->findOrFail($this->id);
    }

    public function syncPaymentStatus(): void
    {
        $this->payment_status = match (true) {
            $this->paid_amount <= 0 => 'unpaid',
            $this->total_cost > 0 && $this->paid_amount >= $this->total_cost => 'paid',
            default => 'partially_paid',
        };
    }

    public function itemsEditable(): bool
    {
        return ! in_array($this->status, ['completed', 'picked_up', 'cancelled', 'unrepairable'], true);
    }

    public function ensureItemsEditable(): void
    {
        if (! $this->itemsEditable()) {
            throw ValidationException::withMessages(['item_price' => 'Buka kembali order sebelum mengubah rincian biaya.']);
        }
    }

    public function recalculateItems(): void
    {
        $this->total_cost = $this->items()->sum('price');
        if ($this->total_cost > 0) {
            $this->is_cost_undetermined = false;
        }
        $this->syncPaymentStatus();
        $this->save();
    }

    public function reverseCommission(): void
    {
        if ($this->commission_amount === null) {
            return;
        }
        $profile = TechnicianProfile::where('store_id', $this->store_id)
            ->where('user_id', $this->technician_id)->lockForUpdate()->firstOrFail();
        $profile->decrement('total_jobs_completed');
        $profile->decrement('total_commission_earned', (float) $this->commission_amount);
        $this->commission_amount = null;
        $this->completed_at = null;
    }

    private function applyStatus(string $newStatus, ?string $notes, ?string $userId): void
    {
        $oldStatus = $this->status;
        $finished = in_array($newStatus, ['completed', 'picked_up'], true);
        if (! $finished) {
            $this->reverseCommission();
        }
        $firstCompletion = $finished && ! $this->completed_at && ! in_array($oldStatus, ['completed', 'picked_up'], true);

        $this->status = $newStatus;

        if ($finished && ! $this->completed_at) {
            $this->completed_at = now();
        }

        if ($newStatus === 'picked_up') {
            $this->picked_up_at = now();
            $warrantyDays = (int) ($this->store?->getSetting('default_warranty_days', 30) ?? 30);
            $this->warranty_ends_at = now()->addDays($warrantyDays);
        }

        $this->save();

        if (in_array($newStatus, ['cancelled', 'unrepairable'], true) && ! in_array($oldStatus, ['cancelled', 'unrepairable'], true)) {
            $inventoryService = app(InventoryService::class);
            foreach ($this->parts()->orderBy('product_id')->get() as $part) {
                $inventoryService->returnPartFromOrder($part, $userId ?: auth()->id());
            }
        }

        if ($firstCompletion && $this->technician_id) {
            $techProfile = TechnicianProfile::withoutGlobalScopes()
                ->where('store_id', $this->store_id)
                ->where('user_id', $this->technician_id)
                ->lockForUpdate()->first();

            if ($techProfile) {
                $commission = $techProfile->calculateOrderCommission($this);
                $this->commission_amount = $commission;
                $this->save();
                $techProfile->increment('total_jobs_completed');
                if ($commission > 0) {
                    $techProfile->increment('total_commission_earned', $commission);
                }
            }
        }

        $this->histories()->create([
            'store_id' => $this->store_id,
            'user_id' => $userId ?: auth()->id(),
            'from_status' => $oldStatus,
            'to_status' => $newStatus,
            'notes' => $notes,
        ]);

        if ($oldStatus !== $newStatus) {
            $statusLabels = [
                'received' => 'Menunggu Diagnosa',
                'diagnosing' => 'Sedang Diagnosa',
                'waiting_approval' => 'Tunggu Konfirmasi',
                'in_progress' => 'Dalam Pengerjaan',
                'waiting_parts' => 'Menunggu Sparepart',
                'testing' => 'Pengujian (QC)',
                'ready_for_pickup' => 'Siap Diambil',
                'completed' => 'Selesai',
                'picked_up' => 'Sudah Diambil',
                'unrepairable' => 'Tidak Bisa Diperbaiki',
                'cancelled' => 'Dibatalkan',
                'pending' => 'Menunggu',
            ];

            $fromLabel = $statusLabels[$oldStatus] ?? ucwords(str_replace('_', ' ', (string) $oldStatus));
            $toLabel = $statusLabels[$newStatus] ?? ucwords(str_replace('_', ' ', $newStatus));

            Reminder::create([
                'store_id' => $this->store_id,
                'user_id' => $this->technician_id,
                'type' => 'status_changed',
                'title' => "Status Berubah: #{$this->order_number}",
                'message' => "Status berubah dari {$fromLabel} ke {$toLabel}".($notes ? " — {$notes}" : '.'),
                'reference_type' => 'service_order',
                'reference_id' => $this->id,
            ]);
        }
    }
}
