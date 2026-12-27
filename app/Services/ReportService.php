<?php

namespace App\Services;

use App\Models\CashTransaction;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ServiceOrder;
use App\Models\ServiceOrderItem;
use App\Models\ServiceOrderPart;
use App\Models\Store;
use App\Models\TechnicianProfile;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Get service orders statistics and volume within a date range.
     */
    public function getServiceStats(Store $store, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = ServiceOrder::where('store_id', $store->id);

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $totalOrders = (clone $query)->count();
        $completedOrders = (clone $query)->whereIn('status', ['completed', 'picked_up'])->count();
        $cancelledOrders = (clone $query)->whereIn('status', ['cancelled', 'unrepairable'])->count();
        $inProgressOrders = (clone $query)->whereNotIn('status', ['completed', 'picked_up', 'cancelled', 'unrepairable'])->count();
        $totalRevenue = (float) (clone $query)->whereIn('status', ['completed', 'picked_up'])->sum('total_cost');

        // Popular services
        $popularServices = ServiceOrderItem::where('store_id', $store->id)
            ->select('name', DB::raw('count(*) as count'), DB::raw('sum(price) as total_amount'))
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        return [
            'total_orders' => $totalOrders,
            'completed_orders' => $completedOrders,
            'cancelled_orders' => $cancelledOrders,
            'in_progress_orders' => $inProgressOrders,
            'total_revenue' => $totalRevenue,
            'popular_services' => $popularServices,
        ];
    }

    /**
     * Get technician productivity and commission earnings report.
     */
    public function getTechnicianStats(Store $store, ?string $startDate = null, ?string $endDate = null): array
    {
        $technicians = TechnicianProfile::where('store_id', $store->id)
            ->with('user')
            ->get();

        $stats = [];
        foreach ($technicians as $tech) {
            $orderQuery = ServiceOrder::where('store_id', $store->id)
                ->where('technician_id', $tech->user_id);

            if ($startDate) {
                $orderQuery->whereDate('created_at', '>=', $startDate);
            }
            if ($endDate) {
                $orderQuery->whereDate('created_at', '<=', $endDate);
            }

            $totalAssigned = (clone $orderQuery)->count();
            $completed = (clone $orderQuery)->whereIn('status', ['completed', 'picked_up'])->count();
            $totalLabor = (float) (clone $orderQuery)->whereIn('status', ['completed', 'picked_up'])->sum('total_cost');

            // Commission calculation based on tech compensation scheme
            $commission = match ($tech->commission_type) {
                'salary' => 0.0,
                'fixed' => $completed * (float) $tech->commission_rate,
                'percentage', 'profit_split' => $tech->commission_rate > 0
                    ? ($totalLabor * ((float) $tech->commission_rate / 100))
                    : 0.0,
                default => 0.0,
            };

            $stats[] = [
                'technician_id' => $tech->user_id,
                'name' => $tech->user?->name ?? 'Teknisi',
                'specialization' => $tech->specialization,
                'commission_type' => $tech->commission_type,
                'total_assigned' => $totalAssigned,
                'completed' => $completed,
                'total_revenue' => $totalLabor,
                'commission_earned' => $commission,
            ];
        }

        return $stats;
    }

    /**
     * Get inventory valuation, low stock count, and top used spareparts.
     */
    public function getInventoryStats(Store $store): array
    {
        $products = Product::where('store_id', $store->id)->get();

        $totalItems = $products->count();
        $totalUnits = $products->sum('stock');
        $totalValuation = $products->sum(function (Product $p) {
            return $p->stock * (float) $p->buy_price;
        });
        $lowStockCount = $products->filter(function (Product $p) {
            return $p->isLowStock();
        })->count();

        // Top used spareparts in repair orders
        $topParts = ServiceOrderPart::where('store_id', $store->id)
            ->with('product')
            ->select('product_id', DB::raw('sum(quantity) as total_qty'), DB::raw('sum(subtotal) as total_revenue'))
            ->groupBy('product_id')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        return [
            'total_items' => $totalItems,
            'total_units' => $totalUnits,
            'total_valuation' => $totalValuation,
            'low_stock_count' => $lowStockCount,
            'top_parts' => $topParts,
        ];
    }

    /**
     * Export service orders as standard CSV string.
     */
    public function exportOrdersCsv(Store $store, ?string $startDate = null, ?string $endDate = null): string
    {
        $query = ServiceOrder::where('store_id', $store->id)
            ->with(['customer', 'device', 'technician'])
            ->latest();

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $orders = $query->get();

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['No. Order', 'Tanggal Masuk', 'Pelanggan', 'No. HP', 'Tipe Perangkat', 'Status', 'Total Biaya (Rp)', 'Terbayar (Rp)', 'Teknisi']);

        foreach ($orders as $o) {
            fputcsv($handle, [
                $o->order_number,
                $o->created_at->format('Y-m-d H:i'),
                $o->customer?->name ?? 'Umum',
                $o->customer?->phone ?? '-',
                ($o->device?->brand ?? '').' '.($o->device?->model ?? ''),
                $o->status,
                (float) $o->total_cost,
                (float) $o->paid_amount,
                $o->technician?->name ?? '-',
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Export complete multi-sheet XLSX workbook covering:
     * 1. Buku Kas
     * 2. Ringkasan Servis
     * 3. Kinerja Teknisi
     * 4. Valuasi Inventaris
     */
    public function exportFullReportXlsx(Store $store, ?string $startDate = null, ?string $endDate = null): string
    {
        $financeService = app(FinanceService::class);
        $summary = $financeService->getFinancialSummary($store, $startDate, $endDate);
        $serviceStats = $this->getServiceStats($store, $startDate, $endDate);
        $techStats = $this->getTechnicianStats($store, $startDate, $endDate);
        $inventoryStats = $this->getInventoryStats($store);

        $periodLabel = ($startDate ?: 'Awal').' s/d '.($endDate ?: 'Sekarang');
        $xlsx = new SimpleXlsxBuilder;

        // =====================================================
        // SHEET 1: BUKU KAS
        // =====================================================
        $txQuery = CashTransaction::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('user')
            ->latest();

        if ($startDate) {
            $txQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $txQuery->whereDate('created_at', '<=', $endDate);
        }
        $transactions = $txQuery->get();

        $ledgerRows = [
            [['value' => "LAPORAN BUKU KAS — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => "Periode: {$periodLabel}", 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
            [],
            [
                ['value' => 'Ringkasan Keuangan', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Nominal (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
            [
                ['value' => 'Pemasukan Kas', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (float) $summary['total_income'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
            ],
            [
                ['value' => 'Pengeluaran Kas', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (float) $summary['total_expense'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
            ],
            [
                ['value' => 'Saldo Kas Riil', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => (float) $summary['net_profit'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ],
            [
                ['value' => 'Piutang Pelanggan', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (float) $summary['total_receivables'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
            ],
            [],
            [
                ['value' => 'Tanggal & Waktu', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Tipe', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Kategori', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Keterangan', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Petugas', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Masuk (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Keluar (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
        ];

        $totalIn = 0.0;
        $totalOut = 0.0;
        foreach ($transactions as $tx) {
            $inVal = $tx->type === 'in' ? (float) $tx->amount : 0.0;
            $outVal = $tx->type === 'out' ? (float) $tx->amount : 0.0;
            $totalIn += $inVal;
            $totalOut += $outVal;

            $ledgerRows[] = [
                ['value' => $tx->created_at->format('d/m/Y H:i'), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $tx->type === 'in' ? 'Masuk' : 'Keluar', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => ucwords(str_replace('_', ' ', (string) $tx->category)), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $tx->description ?: '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $tx->user?->name ?? 'Sistem', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $inVal, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => $outVal, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
            ];
        }

        $ledgerRows[] = [
            ['value' => 'TOTAL MUTASI', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => $totalIn, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => $totalOut, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
        ];

        $xlsx->addSheet('Buku Kas', $ledgerRows);

        // =====================================================
        // SHEET 2: RINGKASAN SERVIS
        // =====================================================
        $ordersQuery = ServiceOrder::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with(['customer', 'device', 'technician'])
            ->latest();

        if ($startDate) {
            $ordersQuery->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $ordersQuery->whereDate('created_at', '<=', $endDate);
        }
        $orders = $ordersQuery->get();

        $serviceRows = [
            [['value' => "RINGKASAN & DAFTAR ORDER SERVIS — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => "Periode: {$periodLabel}", 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
            [],
            [
                ['value' => 'Metrik Order', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Jumlah', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
            [
                ['value' => 'Total Order Masuk', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $serviceStats['total_orders'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [
                ['value' => 'Servis Selesai', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $serviceStats['completed_orders'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [
                ['value' => 'Dalam Proses', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $serviceStats['in_progress_orders'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [
                ['value' => 'Gagal / Dibatalkan', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $serviceStats['cancelled_orders'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [],
            [
                ['value' => 'No. Order', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Tanggal Masuk', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Pelanggan', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'No. HP', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Perangkat', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Status', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Total Biaya (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Terbayar (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Teknisi', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
        ];

        $totalOrderCost = 0.0;
        $totalOrderPaid = 0.0;
        foreach ($orders as $o) {
            $cost = (float) $o->total_cost;
            $paid = (float) $o->paid_amount;
            $totalOrderCost += $cost;
            $totalOrderPaid += $paid;

            $serviceRows[] = [
                ['value' => $o->order_number, 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $o->created_at->format('d/m/Y H:i'), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $o->customer?->name ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $o->customer?->phone ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $o->device?->device_name ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => strtoupper((string) $o->status), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $cost, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => $paid, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => $o->technician?->name ?? 'Belum ditugaskan', 'style' => SimpleXlsxBuilder::STYLE_CELL],
            ];
        }

        $serviceRows[] = [
            ['value' => 'TOTAL ORDER', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => $totalOrderCost, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => $totalOrderPaid, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
        ];

        $xlsx->addSheet('Ringkasan Servis', $serviceRows);

        // =====================================================
        // SHEET 3: KINERJA TEKNISI
        // =====================================================
        $techRows = [
            [['value' => "KINERJA & REKAP KOMISI TEKNISI — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => "Periode: {$periodLabel}", 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
            [],
            [
                ['value' => 'Nama Teknisi', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Sistem Kerja', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Ditugaskan', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Selesai', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Omset Perbaikan (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Estimasi Komisi (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
        ];

        $totalTechRev = 0.0;
        $totalTechComm = 0.0;
        foreach ($techStats as $ts) {
            $rev = (float) $ts['total_revenue'];
            $comm = (float) $ts['commission_earned'];
            $totalTechRev += $rev;
            $totalTechComm += $comm;

            $techRows[] = [
                ['value' => $ts['name'], 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => ($ts['commission_type'] ?? '') === 'salary' ? 'Karyawan (Gaji)' : 'Sistem Komisi', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $ts['total_assigned'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
                ['value' => (int) $ts['completed'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
                ['value' => $rev, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => $comm, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
            ];
        }

        $techRows[] = [
            ['value' => 'TOTAL', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => $totalTechRev, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => $totalTechComm, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
        ];

        $xlsx->addSheet('Kinerja Teknisi', $techRows);

        // =====================================================
        // SHEET 4: VALUASI INVENTARIS
        // =====================================================
        $typeMap = ProductType::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->pluck('name', 'slug')
            ->all();

        $products = Product::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('category')
            ->orderBy('name')
            ->get();

        $invRows = [
            [['value' => "VALUASI INVENTARIS & STOK — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => 'Dicetak pada: '.now()->format('d/m/Y H:i'), 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
            [],
            [
                ['value' => 'Ringkasan Inventaris', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Nilai / Jumlah', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
            [
                ['value' => 'Nilai Aset Stok (Modal)', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => (float) $inventoryStats['total_valuation'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ],
            [
                ['value' => 'Total Macam Item (SKU)', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $inventoryStats['total_items'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [
                ['value' => 'Total Kuantitas Fisik (Unit)', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $inventoryStats['total_units'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [
                ['value' => 'Item Stok Menipis', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (int) $inventoryStats['low_stock_count'], 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
            ],
            [],
            [
                ['value' => 'Nama Produk', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'SKU', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Tipe', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Kategori', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Harga Modal (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Harga Jual (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Stok', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Satuan', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Nilai Stok Modal (Rp)', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Status', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
            ],
        ];

        $totalAsset = 0.0;
        foreach ($products as $prod) {
            $assetVal = (float) $prod->buy_price * (int) $prod->stock;
            $totalAsset += $assetVal;

            $invRows[] = [
                ['value' => $prod->name, 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $prod->sku ?: '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $typeMap[$prod->type] ?? ucfirst((string) $prod->type), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $prod->category?->name ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => (float) $prod->buy_price, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => (float) $prod->sell_price, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => (int) $prod->stock, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_INTEGER],
                ['value' => $prod->unit, 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ['value' => $assetVal, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ['value' => $prod->is_active ? 'Aktif' : 'Nonaktif', 'style' => SimpleXlsxBuilder::STYLE_CELL],
            ];
        }

        $invRows[] = [
            ['value' => 'TOTAL NILAI ASET STOK', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => $totalAsset, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
        ];

        $xlsx->addSheet('Valuasi Inventaris', $invRows);

        return $xlsx->build();
    }
}
