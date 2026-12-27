<?php

namespace Database\Seeders;

use App\Models\CashTransaction;
use App\Models\ExpenseCategory;
use App\Models\Store;
use App\Services\FinanceService;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

class FinanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        $financeService = app(FinanceService::class);
        $tenantContext = app(TenantContext::class);

        $stores = Store::all();

        foreach ($stores as $store) {
            $tenantContext->setStore($store);

            $categories = collect([
                'Operasional & Listrik',
                'Belanja Sparepart & Bahan',
                'Sewa & Internet',
                'Uang Makan & Transport',
            ])->mapWithKeys(function (string $name) use ($store) {
                $cat = ExpenseCategory::firstOrCreate(
                    ['store_id' => $store->id, 'name' => $name],
                    ['description' => "Kategori biaya {$name}"]
                );

                return [$name => $cat->id];
            });

            $cashIns = [
                [
                    'amount' => 2500000,
                    'category' => 'modal_awal',
                    'description' => 'Modal awal kas kasir bulan berjalan',
                    'days_ago' => 14,
                ],
                [
                    'amount' => 450000,
                    'category' => 'pembayaran_servis',
                    'description' => 'Pembayaran servis ganti LCD iPhone 11 (Tunai)',
                    'days_ago' => 10,
                ],
                [
                    'amount' => 275000,
                    'category' => 'pembayaran_servis',
                    'description' => 'Pembayaran servis ganti baterai Samsung A52 (QRIS)',
                    'days_ago' => 7,
                ],
                [
                    'amount' => 650000,
                    'category' => 'pembayaran_servis',
                    'description' => 'Pembayaran servis IC Charging & konektor Xiaomi Poco X3 (Transfer)',
                    'days_ago' => 4,
                ],
                [
                    'amount' => 185000,
                    'category' => 'pendapatan_lain',
                    'description' => 'Penjualan aksesoris tempered glass & kabel fast charging',
                    'days_ago' => 2,
                ],
            ];

            foreach ($cashIns as $in) {
                $tx = CashTransaction::create([
                    'store_id' => $store->id,
                    'user_id' => $store->owner_id,
                    'type' => 'in',
                    'amount' => $in['amount'],
                    'category' => $in['category'],
                    'description' => $in['description'],
                ]);

                $timestamp = now()->subDays($in['days_ago'])->setTime(10, 30);
                if ($timestamp->lt(now()->startOfMonth())) {
                    $timestamp = now()->startOfMonth()->addHours(10);
                }
                $tx->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->saveQuietly();
            }

            $expenses = [
                [
                    'amount' => 350000,
                    'category' => 'Operasional & Listrik',
                    'method' => 'transfer',
                    'notes' => 'Token listrik & tagihan air konter',
                    'days_ago' => 12,
                ],
                [
                    'amount' => 420000,
                    'category' => 'Belanja Sparepart & Bahan',
                    'method' => 'transfer',
                    'notes' => 'Beli timah solder, flux, lem LCD T7000, dan alkohol 99%',
                    'days_ago' => 9,
                ],
                [
                    'amount' => 250000,
                    'category' => 'Sewa & Internet',
                    'method' => 'transfer',
                    'notes' => 'Tagihan WiFi Indihome bulanan konter',
                    'days_ago' => 6,
                ],
                [
                    'amount' => 120000,
                    'category' => 'Uang Makan & Transport',
                    'method' => 'cash',
                    'notes' => 'Uang makan siang teknisi & ongkir ambil sparepart',
                    'days_ago' => 3,
                ],
                [
                    'amount' => 310000,
                    'category' => 'Belanja Sparepart & Bahan',
                    'method' => 'cash',
                    'notes' => 'Restock baterai & konektor cas Type-C',
                    'days_ago' => 1,
                ],
            ];

            foreach ($expenses as $exp) {
                $expense = $financeService->recordExpense(
                    $store,
                    $exp['amount'],
                    $categories[$exp['category']] ?? null,
                    $exp['method'],
                    $store->owner_id,
                    $exp['notes']
                );

                $timestamp = now()->subDays($exp['days_ago'])->setTime(15, 15);
                if ($timestamp->lt(now()->startOfMonth())) {
                    $timestamp = now()->startOfMonth()->addHours(15);
                }

                $expense->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->saveQuietly();

                CashTransaction::where('store_id', $store->id)
                    ->where('reference_type', 'expense')
                    ->where('reference_id', $expense->id)
                    ->update(['created_at' => $timestamp, 'updated_at' => $timestamp]);
            }
        }
    }
}
