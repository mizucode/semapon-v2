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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Parse and normalize an optional date range so start <= end.
     *
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function normalizeDateRange(?string $startDate, ?string $endDate): array
    {
        $start = null;
        $end = null;

        if ($startDate) {
            try {
                $start = Carbon::parse($startDate)->startOfDay();
            } catch (\Throwable) {
                $start = null;
            }
        }

        if ($endDate) {
            try {
                $end = Carbon::parse($endDate)->endOfDay();
            } catch (\Throwable) {
                $end = null;
            }
        }

        if ($start && $end && $start->gt($end)) {
            $swappedStart = $end->copy()->startOfDay();
            $swappedEnd = $start->copy()->endOfDay();
            $start = $swappedStart;
            $end = $swappedEnd;
        }

        return [$start, $end];
    }

    /**
     * Get service orders statistics and volume within a date range.
     */
    public function getServiceStats(Store $store, ?string $startDate = null, ?string $endDate = null, ?string $status = null): array
    {
        [$start, $end] = $this->normalizeDateRange($startDate, $endDate);

        $query = ServiceOrder::where('store_id', $store->id);

        if ($start) {
            $query->where('created_at', '>=', $start);
        }
        if ($end) {
            $query->where('created_at', '<=', $end);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $counts = $query->selectRaw("
            COUNT(*) AS total,
            SUM(CASE WHEN status IN ('completed', 'picked_up') THEN 1 ELSE 0 END) AS finished,
            SUM(CASE WHEN status IN ('cancelled', 'unrepairable') THEN 1 ELSE 0 END) AS cancelled,
            SUM(CASE WHEN status IN ('completed', 'picked_up') THEN total_cost ELSE 0 END) AS revenue
        ")->first();
        $totalOrders = (int) $counts->total;
        $completedOrders = (int) $counts->finished;
        $cancelledOrders = (int) $counts->cancelled;
        $inProgressOrders = $totalOrders - $completedOrders - $cancelledOrders;
        $totalRevenue = (float) $counts->revenue;

        // Popular services within the same date range
        $popularQuery = ServiceOrderItem::where('service_order_items.store_id', $store->id)
            ->join('service_orders', 'service_orders.id', '=', 'service_order_items.service_order_id')
            ->where('service_orders.store_id', $store->id);

        if ($start) {
            $popularQuery->where('service_orders.created_at', '>=', $start);
        }
        if ($end) {
            $popularQuery->where('service_orders.created_at', '<=', $end);
        }
        if ($status) {
            $popularQuery->where('service_orders.status', $status);
        }

        $popularServices = $popularQuery
            ->select('service_order_items.name', DB::raw('count(*) as count'), DB::raw('sum(service_order_items.price) as total_amount'))
            ->groupBy('service_order_items.name')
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
    public function getTechnicianStats(Store $store, ?string $startDate = null, ?string $endDate = null, string $status = 'all'): array
    {
        $technicians = TechnicianProfile::where('store_id', $store->id)
            ->with(['user', 'membership'])
            ->get();

        $technicians = match ($status) {
            'active' => $technicians->filter(fn (TechnicianProfile $tech) => $tech->isActive())->values(),
            'inactive' => $technicians->filter(fn (TechnicianProfile $tech) => ! $tech->isActive())->values(),
            default => $technicians,
        };

        if ($technicians->isEmpty()) {
            return [];
        }

        [$start, $end] = $this->normalizeDateRange($startDate, $endDate);

        $orderQuery = ServiceOrder::where('store_id', $store->id)
            ->whereIn('technician_id', $technicians->pluck('user_id')->filter());

        if ($start) {
            $orderQuery->where('created_at', '>=', $start);
        }
        if ($end) {
            $orderQuery->where('created_at', '<=', $end);
        }

        $aggregated = (clone $orderQuery)
            ->selectRaw("
                technician_id,
                COUNT(*) as total_assigned,
                SUM(CASE WHEN status IN ('completed', 'picked_up') THEN commission_amount ELSE 0 END) as commissions,
                SUM(CASE WHEN status IN ('completed', 'picked_up') THEN 1 ELSE 0 END) as completed_count,
                COALESCE(SUM(CASE WHEN status IN ('completed', 'picked_up') THEN total_cost ELSE 0 END), 0) as total_revenue
            ")
            ->groupBy('technician_id')
            ->get()
            ->keyBy('technician_id');

        $profiles = $technicians->keyBy('user_id');
        $legacyCommissions = [];
        $legacyOrders = $orderQuery->whereIn('status', ['completed', 'picked_up'])->whereNull('commission_amount')
            ->select(['id', 'technician_id', 'total_cost'])
            ->withSum('parts as parts_cost', DB::raw('cost_price * quantity'))->lazyById(500);
        foreach ($legacyOrders as $order) {
            $id = $order->technician_id;
            $legacyCommissions[$id] = ($legacyCommissions[$id] ?? 0) + $profiles[$id]->calculateOrderCommission($order);
        }

        $stats = [];
        foreach ($technicians as $tech) {
            $row = $aggregated->get($tech->user_id);
            $totalAssigned = (int) ($row->total_assigned ?? 0);
            $completed = (int) ($row->completed_count ?? 0);
            $totalLabor = (float) ($row->total_revenue ?? 0);

            $commission = round((float) ($row->commissions ?? 0) + ($legacyCommissions[$tech->user_id] ?? 0), 2);

            $stats[] = [
                'technician_id' => $tech->user_id,
                'name' => $tech->user?->name ?? 'Teknisi',
                'specialization' => $tech->specialization,
                'commission_type' => $tech->commission_type,
                'is_active' => $tech->isActive(),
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
        $summary = Product::where('store_id', $store->id)
            ->selectRaw('
                COUNT(*) as total_items,
                COALESCE(SUM(stock), 0) as total_units,
                COALESCE(SUM(stock * buy_price), 0) as total_valuation,
                SUM(CASE WHEN stock <= min_stock THEN 1 ELSE 0 END) as low_stock_count
            ')
            ->first();

        $totalItems = (int) ($summary->total_items ?? 0);
        $totalUnits = (int) ($summary->total_units ?? 0);
        $totalValuation = (float) ($summary->total_valuation ?? 0);
        $lowStockCount = (int) ($summary->low_stock_count ?? 0);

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
    public function exportOrdersCsv(Store $store, ?string $startDate = null, ?string $endDate = null, ?string $status = null, bool $stream = false): string
    {
        [$start, $end] = $this->normalizeDateRange($startDate, $endDate);

        $query = ServiceOrder::where('store_id', $store->id)
            ->with(['customer', 'device', 'technician'])
            ->latest();

        if ($start) {
            $query->where('created_at', '>=', $start);
        }
        if ($end) {
            $query->where('created_at', '<=', $end);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $orders = $query->orderByDesc('id')->lazy(500);

        $handle = $stream ? fopen('php://output', 'w') : fopen('php://temp', 'r+');
        $this->writeCsvRow($handle, ['No. Order', 'Tanggal Masuk', 'Pelanggan', 'No. HP', 'Tipe Perangkat', 'Status', 'Total Biaya (Rp)', 'Terbayar (Rp)', 'Teknisi']);

        foreach ($orders as $o) {
            $this->writeCsvRow($handle, [
                $o->order_number,
                $o->created_at->format('Y-m-d H:i'),
                $o->customer?->name ?? 'Umum',
                $o->customer?->display_phone ?: '-',
                ($o->device?->brand ?? '').' '.($o->device?->model ?? ''),
                $o->status,
                (float) $o->total_cost,
                (float) $o->paid_amount,
                $o->technician?->name ?? '-',
            ]);
        }

        return $this->finishCsv($handle, $stream);
    }

    /**
     * Export CSV tailored to the active report tab and its active filters.
     */
    public function exportTabCsv(
        Store $store,
        string $tab,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $orderStatus = null,
        string $technicianStatus = 'all',
        bool $stream = false
    ): string {
        return match ($tab) {
            'financial' => $this->exportCashFlowCsv($store, $startDate, $endDate, $stream),
            'technicians' => $this->exportTechniciansCsv($store, $startDate, $endDate, $technicianStatus, $stream),
            'inventory' => $this->exportInventoryCsv($store, $stream),
            default => $this->exportOrdersCsv($store, $startDate, $endDate, $orderStatus, $stream),
        };
    }

    /**
     * Export single-sheet XLSX tailored to the active report tab and its active filters.
     */
    public function exportTabXlsx(
        Store $store,
        string $tab,
        ?string $startDate = null,
        ?string $endDate = null,
        ?string $orderStatus = null,
        string $technicianStatus = 'all'
    ): string {
        $periodLabel = $this->formatPeriodLabel($startDate, $endDate);
        $xlsx = new SimpleXlsxBuilder;

        match ($tab) {
            'financial' => $this->appendCashFlowSheet($xlsx, $store, $startDate, $endDate, $periodLabel),
            'technicians' => $this->appendTechnicianSheet($xlsx, $store, $startDate, $endDate, $periodLabel, $technicianStatus),
            'inventory' => $this->appendInventorySheet($xlsx, $store),
            default => $this->appendServiceSheet($xlsx, $store, $startDate, $endDate, $periodLabel, $orderStatus),
        };

        return $xlsx->build();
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
        $periodLabel = $this->formatPeriodLabel($startDate, $endDate);
        $xlsx = new SimpleXlsxBuilder;

        $this->appendCashFlowSheet($xlsx, $store, $startDate, $endDate, $periodLabel);
        $this->appendServiceSheet($xlsx, $store, $startDate, $endDate, $periodLabel);
        $this->appendTechnicianSheet($xlsx, $store, $startDate, $endDate, $periodLabel);
        $this->appendInventorySheet($xlsx, $store);

        return $xlsx->build();
    }

    private function formatPeriodLabel(?string $startDate, ?string $endDate): string
    {
        if ($startDate && $endDate && $startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        return ($startDate ?: 'Awal').' s/d '.($endDate ?: 'Sekarang');
    }

    private function exportCashFlowCsv(Store $store, ?string $startDate = null, ?string $endDate = null, bool $stream = false): string
    {
        [$rangeStart, $rangeEnd] = $this->normalizeDateRange($startDate, $endDate);

        $txQuery = CashTransaction::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('user')
            ->latest();

        if ($rangeStart) {
            $txQuery->where('created_at', '>=', $rangeStart);
        }
        if ($rangeEnd) {
            $txQuery->where('created_at', '<=', $rangeEnd);
        }

        $handle = $stream ? fopen('php://output', 'w') : fopen('php://temp', 'r+');
        $this->writeCsvRow($handle, ['Tanggal & Waktu', 'Tipe', 'Kategori', 'Keterangan', 'Petugas', 'Masuk (Rp)', 'Keluar (Rp)']);

        foreach ($txQuery->orderByDesc('id')->lazy(500) as $tx) {
            $this->writeCsvRow($handle, [
                $tx->created_at->format('Y-m-d H:i'),
                $tx->type === 'in' ? 'Masuk' : 'Keluar',
                ucwords(str_replace('_', ' ', (string) $tx->category)),
                $tx->description ?: '-',
                $tx->user?->name ?? 'Sistem',
                $tx->type === 'in' ? (float) $tx->amount : 0.0,
                $tx->type === 'out' ? (float) $tx->amount : 0.0,
            ]);
        }

        return $this->finishCsv($handle, $stream);
    }

    private function exportTechniciansCsv(
        Store $store,
        ?string $startDate = null,
        ?string $endDate = null,
        string $statusFilter = 'all',
        bool $stream = false
    ): string {
        $techStats = $this->getTechnicianStats($store, $startDate, $endDate, $statusFilter);

        $handle = $stream ? fopen('php://output', 'w') : fopen('php://temp', 'r+');
        $this->writeCsvRow($handle, ['Nama Teknisi', 'Sistem Kerja', 'Status', 'Ditugaskan', 'Selesai', 'Omset Perbaikan (Rp)', 'Estimasi Komisi (Rp)']);

        foreach ($techStats as $ts) {
            $this->writeCsvRow($handle, [
                $ts['name'],
                ($ts['commission_type'] ?? '') === 'salary' ? 'Karyawan (Gaji)' : 'Sistem Komisi',
                ($ts['is_active'] ?? true) ? 'Aktif' : 'Nonaktif',
                (int) $ts['total_assigned'],
                (int) $ts['completed'],
                (float) $ts['total_revenue'],
                (float) $ts['commission_earned'],
            ]);
        }

        return $this->finishCsv($handle, $stream);
    }

    private function exportInventoryCsv(Store $store, bool $stream = false): string
    {
        $typeMap = ProductType::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->pluck('name', 'slug')
            ->all();

        $products = Product::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('category')
            ->orderBy('name')->orderBy('id')
            ->lazy(500);

        $handle = $stream ? fopen('php://output', 'w') : fopen('php://temp', 'r+');
        $this->writeCsvRow($handle, ['Nama Produk', 'SKU', 'Tipe', 'Kategori', 'Harga Modal (Rp)', 'Harga Jual (Rp)', 'Stok', 'Satuan', 'Nilai Stok Modal (Rp)', 'Status']);

        foreach ($products as $prod) {
            $this->writeCsvRow($handle, [
                $prod->name,
                $prod->sku ?: '-',
                $typeMap[$prod->type] ?? ucfirst((string) $prod->type),
                $prod->category?->name ?? '-',
                (float) $prod->buy_price,
                (float) $prod->sell_price,
                (int) $prod->stock,
                $prod->unit,
                (float) $prod->buy_price * (int) $prod->stock,
                $prod->is_active ? 'Aktif' : 'Nonaktif',
            ]);
        }

        return $this->finishCsv($handle, $stream);
    }

    /**
     * @param  resource  $handle
     * @param  list<mixed>  $cells
     */
    private function writeCsvRow(mixed $handle, array $cells): void
    {
        foreach ($cells as $index => $value) {
            if (is_string($value) && ! is_numeric($value) && preg_match('/^(?:[\t\r\n]|[\p{Z}\s\x{FEFF}]*[=+@\-＝＋＠－])/u', $value)) {
                $cells[$index] = "'".$value;
            }
        }
        fputcsv($handle, $cells, ',', '"', '');
    }

    /** @param resource $handle */
    private function finishCsv(mixed $handle, bool $stream): string
    {
        if ($stream) {
            fclose($handle);

            return '';
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function appendCashFlowSheet(
        SimpleXlsxBuilder $xlsx,
        Store $store,
        ?string $startDate,
        ?string $endDate,
        string $periodLabel
    ): void {
        [$rangeStart, $rangeEnd] = $this->normalizeDateRange($startDate, $endDate);
        $summary = app(FinanceService::class)->getFinancialSummary($store, $startDate, $endDate);

        $txQuery = CashTransaction::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('user')
            ->latest();

        if ($rangeStart) {
            $txQuery->where('created_at', '>=', $rangeStart);
        }
        if ($rangeEnd) {
            $txQuery->where('created_at', '<=', $rangeEnd);
        }
        $transactions = $txQuery->orderByDesc('id')->lazy(500);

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

        $rows = (function () use ($ledgerRows, $transactions): \Generator {
            yield from $ledgerRows;
            $totalIn = 0.0;
            $totalOut = 0.0;
            foreach ($transactions as $tx) {
                $inVal = $tx->type === 'in' ? (float) $tx->amount : 0.0;
                $outVal = $tx->type === 'out' ? (float) $tx->amount : 0.0;
                $totalIn += $inVal;
                $totalOut += $outVal;

                yield [
                    ['value' => $tx->created_at->format('d/m/Y H:i'), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $tx->type === 'in' ? 'Masuk' : 'Keluar', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => ucwords(str_replace('_', ' ', (string) $tx->category)), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $tx->description ?: '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $tx->user?->name ?? 'Sistem', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $inVal, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                    ['value' => $outVal, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                ];
            }

            yield [
                ['value' => 'TOTAL MUTASI', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
                ['value' => $totalIn, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
                ['value' => $totalOut, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ];

        })();
        $xlsx->addSheet('Buku Kas', $rows);
    }

    private function appendServiceSheet(
        SimpleXlsxBuilder $xlsx,
        Store $store,
        ?string $startDate,
        ?string $endDate,
        string $periodLabel,
        ?string $orderStatus = null
    ): void {
        [$rangeStart, $rangeEnd] = $this->normalizeDateRange($startDate, $endDate);
        $serviceStats = $this->getServiceStats($store, $startDate, $endDate, $orderStatus);

        $ordersQuery = ServiceOrder::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with(['customer', 'device', 'technician'])
            ->latest();

        if ($rangeStart) {
            $ordersQuery->where('created_at', '>=', $rangeStart);
        }
        if ($rangeEnd) {
            $ordersQuery->where('created_at', '<=', $rangeEnd);
        }
        if ($orderStatus) {
            $ordersQuery->where('status', $orderStatus);
        }
        $orders = $ordersQuery->orderByDesc('id')->lazy(500);

        $subtitle = "Periode: {$periodLabel}";
        if ($orderStatus) {
            $subtitle .= ' | Status: '.strtoupper($orderStatus);
        }

        $serviceRows = [
            [['value' => "RINGKASAN & DAFTAR ORDER SERVIS — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => $subtitle, 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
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

        $rows = (function () use ($serviceRows, $orders): \Generator {
            yield from $serviceRows;
            $totalOrderCost = 0.0;
            $totalOrderPaid = 0.0;
            foreach ($orders as $o) {
                $cost = (float) $o->total_cost;
                $paid = (float) $o->paid_amount;
                $totalOrderCost += $cost;
                $totalOrderPaid += $paid;

                yield [
                    ['value' => $o->order_number, 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $o->created_at->format('d/m/Y H:i'), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $o->customer?->name ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $o->customer?->display_phone ?: '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $o->device?->device_name ?? '-', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => strtoupper((string) $o->status), 'style' => SimpleXlsxBuilder::STYLE_CELL],
                    ['value' => $cost, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                    ['value' => $paid, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_CURRENCY],
                    ['value' => $o->technician?->name ?? 'Belum ditugaskan', 'style' => SimpleXlsxBuilder::STYLE_CELL],
                ];
            }

            yield [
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

        })();
        $xlsx->addSheet('Ringkasan Servis', $rows);
    }

    private function appendTechnicianSheet(
        SimpleXlsxBuilder $xlsx,
        Store $store,
        ?string $startDate,
        ?string $endDate,
        string $periodLabel,
        string $statusFilter = 'all'
    ): void {
        $techStats = $this->getTechnicianStats($store, $startDate, $endDate, $statusFilter);

        $subtitle = "Periode: {$periodLabel}";
        if ($statusFilter !== 'all') {
            $subtitle .= ' | Status: '.($statusFilter === 'active' ? 'Aktif' : 'Nonaktif');
        }

        $techRows = [
            [['value' => "KINERJA & REKAP KOMISI TEKNISI — {$store->name}", 'style' => SimpleXlsxBuilder::STYLE_TITLE]],
            [['value' => $subtitle, 'style' => SimpleXlsxBuilder::STYLE_SUBTITLE]],
            [],
            [
                ['value' => 'Nama Teknisi', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Sistem Kerja', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
                ['value' => 'Status', 'style' => SimpleXlsxBuilder::STYLE_HEADER],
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
                ['value' => ($ts['is_active'] ?? true) ? 'Aktif' : 'Nonaktif', 'style' => SimpleXlsxBuilder::STYLE_CELL],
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
            ['value' => '', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_LABEL],
            ['value' => $totalTechRev, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
            ['value' => $totalTechComm, 'type' => 'n', 'style' => SimpleXlsxBuilder::STYLE_TOTAL_CURRENCY],
        ];

        $xlsx->addSheet('Kinerja Teknisi', $techRows);
    }

    private function appendInventorySheet(SimpleXlsxBuilder $xlsx, Store $store): void
    {
        $inventoryStats = $this->getInventoryStats($store);

        $typeMap = ProductType::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->pluck('name', 'slug')
            ->all();

        $products = Product::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->with('category')
            ->orderBy('name')->orderBy('id')
            ->lazy(500);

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

        $rows = (function () use ($invRows, $products, $typeMap): \Generator {
            yield from $invRows;
            $totalAsset = 0.0;
            foreach ($products as $prod) {
                $assetVal = (float) $prod->buy_price * (int) $prod->stock;
                $totalAsset += $assetVal;

                yield [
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

            yield [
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

        })();
        $xlsx->addSheet('Valuasi Inventaris', $rows);
    }

    /**
     * Get daily service orders count and completed revenue trend.
     *
     * @return array{points: list<array{date: string, label: string, full_date: string, orders: int, revenue: float, percent: float}>, max_revenue: float, max_orders: int, total_revenue: float, total_orders: int}
     */
    public function getDailyServiceTrend(Store $store, ?string $startDate = null, ?string $endDate = null, ?string $status = null): array
    {
        [$rangeStart, $rangeEnd] = $this->normalizeDateRange($startDate, $endDate);

        $query = ServiceOrder::where('store_id', $store->id);

        if ($rangeStart) {
            $query->where('created_at', '>=', $rangeStart);
        }
        if ($rangeEnd) {
            $query->where('created_at', '<=', $rangeEnd);
        }
        if ($status) {
            $query->where('status', $status);
        }

        $dailyRows = $query
            ->selectRaw("
                DATE(created_at) as tx_date,
                COUNT(*) as orders_count,
                COALESCE(SUM(CASE WHEN status IN ('completed', 'picked_up') THEN total_cost ELSE 0 END), 0) as total_revenue
            ")
            ->groupBy('tx_date')
            ->orderBy('tx_date')
            ->get()
            ->keyBy('tx_date');

        $start = $rangeStart ? $rangeStart->copy()->startOfDay() : now()->startOfMonth();
        $end = $rangeEnd ? $rangeEnd->copy()->startOfDay() : now()->startOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $points = [];
        $daySpan = $start->diffInDays($end) + 1;

        if ($daySpan <= 45) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $row = $dailyRows->get($key);
                $points[] = [
                    'date' => $key,
                    'label' => $cursor->format('d/m'),
                    'full_date' => $cursor->translatedFormat('d M Y'),
                    'orders' => (int) ($row->orders_count ?? 0),
                    'revenue' => (float) ($row->total_revenue ?? 0),
                    'percent' => 0.0,
                ];
                $cursor->addDay();
            }
        } else {
            foreach ($dailyRows as $dateKey => $row) {
                $date = Carbon::parse($dateKey);
                $points[] = [
                    'date' => $dateKey,
                    'label' => $date->format('d/m'),
                    'full_date' => $date->translatedFormat('d M Y'),
                    'orders' => (int) $row->orders_count,
                    'revenue' => (float) $row->total_revenue,
                    'percent' => 0.0,
                ];
            }
        }

        $totalRevenue = array_sum(array_column($points, 'revenue'));
        $totalOrders = array_sum(array_column($points, 'orders'));
        $maxRevenue = ! empty($points) ? (float) max(array_column($points, 'revenue')) : 0.0;
        $maxOrders = ! empty($points) ? (int) max(array_column($points, 'orders')) : 0;

        foreach ($points as &$point) {
            if ($maxRevenue > 0) {
                $point['percent'] = round(($point['revenue'] / $maxRevenue) * 100, 1);
            } elseif ($maxOrders > 0) {
                $point['percent'] = round(($point['orders'] / $maxOrders) * 100, 1);
            }
        }
        unset($point);

        return [
            'points' => $points,
            'max_revenue' => $maxRevenue,
            'max_orders' => $maxOrders,
            'total_revenue' => (float) $totalRevenue,
            'total_orders' => (int) $totalOrders,
        ];
    }

    /**
     * Get daily cash flow (income vs expense) trend for the financial report tab.
     *
     * @return array{points: list<array{date: string, label: string, full_date: string, income: float, expense: float, income_percent: float, expense_percent: float, count: int}>, max: float, total_income: float, total_expense: float}
     */
    public function getDailyCashFlowTrend(Store $store, ?string $startDate = null, ?string $endDate = null): array
    {
        [$rangeStart, $rangeEnd] = $this->normalizeDateRange($startDate, $endDate);

        $query = CashTransaction::where('store_id', $store->id);

        if ($rangeStart) {
            $query->where('created_at', '>=', $rangeStart);
        }
        if ($rangeEnd) {
            $query->where('created_at', '<=', $rangeEnd);
        }

        $dailyRows = $query
            ->selectRaw("
                DATE(created_at) as tx_date,
                COALESCE(SUM(CASE WHEN type = 'in' THEN amount ELSE 0 END), 0) as income_amount,
                COALESCE(SUM(CASE WHEN type = 'out' THEN amount ELSE 0 END), 0) as expense_amount,
                COUNT(*) as tx_count
            ")
            ->groupBy('tx_date')
            ->orderBy('tx_date')
            ->get()
            ->keyBy('tx_date');

        $start = $rangeStart ? $rangeStart->copy()->startOfDay() : now()->startOfMonth();
        $end = $rangeEnd ? $rangeEnd->copy()->startOfDay() : now()->startOfDay();
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $points = [];
        $daySpan = $start->diffInDays($end) + 1;

        if ($daySpan <= 45) {
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $key = $cursor->toDateString();
                $row = $dailyRows->get($key);
                $points[] = [
                    'date' => $key,
                    'label' => $cursor->format('d/m'),
                    'full_date' => $cursor->translatedFormat('d M Y'),
                    'income' => (float) ($row->income_amount ?? 0),
                    'expense' => (float) ($row->expense_amount ?? 0),
                    'income_percent' => 0.0,
                    'expense_percent' => 0.0,
                    'count' => (int) ($row->tx_count ?? 0),
                ];
                $cursor->addDay();
            }
        } else {
            foreach ($dailyRows as $dateKey => $row) {
                $date = Carbon::parse($dateKey);
                $points[] = [
                    'date' => $dateKey,
                    'label' => $date->format('d/m'),
                    'full_date' => $date->translatedFormat('d M Y'),
                    'income' => (float) $row->income_amount,
                    'expense' => (float) $row->expense_amount,
                    'income_percent' => 0.0,
                    'expense_percent' => 0.0,
                    'count' => (int) $row->tx_count,
                ];
            }
        }

        $totalIncome = array_sum(array_column($points, 'income'));
        $totalExpense = array_sum(array_column($points, 'expense'));
        $max = 0.0;
        foreach ($points as $p) {
            $max = max($max, $p['income'], $p['expense']);
        }

        foreach ($points as &$point) {
            $point['income_percent'] = $max > 0 ? round(($point['income'] / $max) * 100, 1) : 0.0;
            $point['expense_percent'] = $max > 0 ? round(($point['expense'] / $max) * 100, 1) : 0.0;
        }
        unset($point);

        return [
            'points' => $points,
            'max' => (float) $max,
            'total_income' => (float) $totalIncome,
            'total_expense' => (float) $totalExpense,
        ];
    }

    /**
     * Get expense breakdown grouped by cash transaction category.
     *
     * @return list<array{category: string, label: string, total: float, count: int, percent: float}>
     */
    public function getExpenseCategoryBreakdown(Store $store, ?string $startDate = null, ?string $endDate = null): array
    {
        [$start, $end] = $this->normalizeDateRange($startDate, $endDate);

        $query = CashTransaction::where('store_id', $store->id)
            ->where('type', 'out');

        if ($start) {
            $query->where('created_at', '>=', $start);
        }
        if ($end) {
            $query->where('created_at', '<=', $end);
        }

        $rows = $query
            ->selectRaw('COALESCE(category, "lainnya") as cat_key, SUM(amount) as total_amount, COUNT(*) as tx_count')
            ->groupBy('cat_key')
            ->orderByDesc('total_amount')
            ->get();

        $grandTotal = (float) $rows->sum('total_amount');

        $labels = [
            'expense' => 'Biaya Operasional',
            'supplier_payment' => 'Pembayaran Supplier / Kulakan',
            'purchase' => 'Pembelian Barang',
            'refund' => 'Refund Pelanggan',
            'commission' => 'Pembayaran Komisi',
            'salary' => 'Gaji Karyawan',
            'lainnya' => 'Lainnya',
        ];

        return $rows->map(function ($row) use ($grandTotal, $labels) {
            $key = (string) $row->cat_key;
            $total = (float) $row->total_amount;

            return [
                'category' => $key,
                'label' => $labels[$key] ?? ucwords(str_replace('_', ' ', $key)),
                'total' => $total,
                'count' => (int) $row->tx_count,
                'percent' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }
}
