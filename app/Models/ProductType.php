<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ProductType extends Model
{
    use BelongsToTenant;
    use HasUlids;

    /**
     * @var list<array{slug: string, name: string, description: string}>
     */
    public const DEFAULTS = [
        ['slug' => 'sparepart', 'name' => 'Sparepart', 'description' => 'Suku cadang untuk perbaikan perangkat'],
        ['slug' => 'accessory', 'name' => 'Aksesoris', 'description' => 'Aksesoris pendukung seperti casing, charger, dan kabel'],
        ['slug' => 'unit', 'name' => 'Unit HP', 'description' => 'Perangkat handphone atau unit siap jual'],
        ['slug' => 'other', 'name' => 'Lainnya', 'description' => 'Barang inventaris lainnya'],
    ];

    protected $fillable = [
        'store_id',
        'name',
        'slug',
        'description',
    ];

    protected static function booted(): void
    {
        static::creating(function (ProductType $type) {
            if (empty($type->slug)) {
                $baseSlug = Str::slug($type->name) ?: 'type';
                $slug = $baseSlug;
                $counter = 2;

                while (static::where('store_id', $type->store_id)->where('slug', $slug)->exists()) {
                    $slug = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $type->slug = $slug;
            }
        });
    }

    public static function ensureDefaultsForStore(string $storeId): void
    {
        if (static::where('store_id', $storeId)->exists()) {
            return;
        }

        foreach (self::DEFAULTS as $item) {
            static::create([
                'store_id' => $storeId,
                'name' => $item['name'],
                'slug' => $item['slug'],
                'description' => $item['description'],
            ]);
        }
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
