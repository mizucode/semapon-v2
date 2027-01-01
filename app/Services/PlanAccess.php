<?php

namespace App\Services;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Service;
use App\Models\Store;
use Illuminate\Support\Facades\DB;

class PlanAccess
{
    public const LIMITS = [
        'photos' => 'Foto per order',
        'order_proofs' => 'Bukti pembayaran per order',
        'payment_proofs' => 'Bukti per transaksi',
        'products' => 'Produk aktif',
        'services' => 'Jasa aktif',
        'excel' => 'Ekspor Excel per bulan',
        'report_days' => 'Rentang laporan (hari)',
    ];

    public const FLAGS = [
        'csv' => 'Ekspor CSV',
        'full_excel' => 'Excel gabungan dari Keuangan',
        'receipt_logo' => 'Logo toko pada nota',
        'receipt_header' => 'Judul nota kustom',
        'receipt_footer' => 'Footer nota kustom',
        'receipt_theme_color' => 'Warna nota kustom',
        'remove_branding' => 'Hilangkan merek Semapon pada nota',
        'whatsapp_template' => 'Template WhatsApp kustom',
    ];

    public static function defaults(string $slug): array
    {
        $free = $slug === 'free';
        $limits = match ($slug) {
            'free' => ['photos' => 1, 'order_proofs' => 1, 'payment_proofs' => 1, 'products' => 50, 'services' => 20, 'excel' => 1, 'report_days' => 31],
            'pro' => ['photos' => 5, 'payment_proofs' => 1, 'products' => 500, 'services' => 200, 'report_days' => 365],
            'business' => ['photos' => 15, 'payment_proofs' => 5],
            default => ['payment_proofs' => 1],
        };

        return $limits + array_fill_keys(array_keys(self::LIMITS), null)
            + ['csv' => true] + array_fill_keys(array_keys(self::FLAGS), ! $free);
    }

    public static function forPlan(Plan $plan): array
    {
        return ($plan->features ?? []) + self::defaults($plan->slug);
    }

    public static function forStore(Store $store): array
    {
        $plan = $store->getPlanModel();

        return $plan ? self::forPlan($plan) : self::defaults($store->usesFreePlan() ? 'free' : $store->plan);
    }

    public static function reachedCatalogLimit(Store $store, string $feature, ?int $activeCount = null): ?int
    {
        $limit = self::forStore($store)[$feature];
        if ($limit === null) {
            return null;
        }

        return ($activeCount ?? self::activeCatalogCount($store, $feature)) >= $limit ? $limit : null;
    }

    public static function activeCatalogCount(Store $store, string $feature): int
    {
        $query = match ($feature) {
            'products' => Product::query(),
            'services' => Service::query(),
        };

        return $query->where('store_id', $store->id)->where('is_active', true)->count();
    }

    public static function exportsUsed(Store $store, ?string $month = null): int
    {
        return (int) DB::table('plan_exports')->where('store_id', $store->id)
            ->where('month', $month ?? now()->format('Y-m'))->value('used');
    }

    /** @param array{excel: int|null, full_excel: bool} $features */
    public static function canExportExcel(array $features, int $used, bool $full): bool
    {
        return (! $full || $features['full_excel'])
            && ($features['excel'] === null || $used < $features['excel']);
    }

    public static function excel(Store $store, bool $full, callable $generate): ?string
    {
        return DB::transaction(function () use ($store, $full, $generate): ?string {
            $store = Store::lockForUpdate()->findOrFail($store->id);
            $features = self::forStore($store);
            $month = now()->format('Y-m');
            $used = self::exportsUsed($store, $month);
            if (! self::canExportExcel($features, $used, $full)) {
                return null;
            }

            $file = $generate();
            if ($file === '') {
                throw new \RuntimeException('File Excel kosong.');
            }
            DB::table('plan_exports')->updateOrInsert(
                ['store_id' => $store->id, 'month' => $month],
                ['used' => $used + 1]
            );

            return $file;
        });
    }
}
