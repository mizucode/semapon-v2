<?php

namespace App\Livewire\ActivityLog;

use App\Models\CashTransaction;
use App\Models\ServiceOrderHistory;
use App\Models\StockMovement;
use App\Services\TenantContext;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app', ['title' => 'Log Aktivitas', 'breadcrumbs' => [['label' => 'Log Aktivitas']]])]
class ActivityLogIndex extends Component
{
    public string $category = 'all'; // all, order, finance, inventory

    public string $search = '';

    public int $limit = 30;

    /** @var array<string, string> */
    private const STATUS_LABELS = [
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

    public function updatedCategory(): void
    {
        $this->limit = 30;
    }

    public function updatedSearch(): void
    {
        $this->limit = 30;
    }

    public function loadMore(): void
    {
        $this->limit += 30;
    }

    public function render(TenantContext $tenantContext)
    {
        $store = $tenantContext->getStore();
        $activities = collect();

        if ($store) {
            $fetchPerSource = $this->search !== '' ? $this->limit * 3 : $this->limit + 1;

            if (in_array($this->category, ['all', 'order'], true)) {
                $activities = $activities->concat($this->loadOrderActivities($store->id, $fetchPerSource));
            }

            if (in_array($this->category, ['all', 'finance'], true)) {
                $activities = $activities->concat($this->loadFinanceActivities($store->id, $fetchPerSource));
            }

            if (in_array($this->category, ['all', 'inventory'], true)) {
                $activities = $activities->concat($this->loadInventoryActivities($store->id, $fetchPerSource));
            }

            if ($this->search !== '') {
                $needle = mb_strtolower(trim($this->search));
                $activities = $activities->filter(function (array $item) use ($needle): bool {
                    $haystack = mb_strtolower($item['title'].' '.$item['description'].' '.$item['actor']);

                    return str_contains($haystack, $needle);
                });
            }

            $activities = $activities
                ->sortByDesc('timestamp')
                ->values();
        }

        $hasMore = $activities->count() > $this->limit;
        $visibleActivities = $activities->take($this->limit);

        return view('livewire.activity-log.activity-log-index', [
            'activities' => $visibleActivities,
            'hasMore' => $hasMore,
        ]);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadOrderActivities(string $storeId, int $limit): Collection
    {
        return ServiceOrderHistory::withoutGlobalScopes()
            ->with(['order:id,order_number', 'user:id,name'])
            ->where('store_id', $storeId)
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function (ServiceOrderHistory $row): array {
                $orderNumber = $row->order?->order_number ?? '-';
                $from = self::STATUS_LABELS[$row->from_status] ?? ($row->from_status ?: 'Baru');
                $to = self::STATUS_LABELS[$row->to_status] ?? $row->to_status;
                $desc = "Status berubah dari {$from} ke {$to}".($row->notes ? " — {$row->notes}" : '.');

                return [
                    'id' => 'order-'.$row->id,
                    'category' => 'order',
                    'badge' => 'Order Servis',
                    'variant' => 'info',
                    'icon' => 'clipboard-list',
                    'iconClass' => 'bg-blue-50 text-blue-600',
                    'title' => "Update Order {$orderNumber}",
                    'description' => $desc,
                    'actor' => $row->user?->name ?? 'Sistem',
                    'url' => $row->service_order_id ? route('orders.show', $row->service_order_id) : null,
                    'urlLabel' => 'Buka Order',
                    'created_at' => $row->created_at,
                    'timestamp' => $row->created_at?->getTimestamp() ?? 0,
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadFinanceActivities(string $storeId, int $limit): Collection
    {
        return CashTransaction::withoutGlobalScopes()
            ->with(['user:id,name'])
            ->where('store_id', $storeId)
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function (CashTransaction $row): array {
                $isIn = $row->type === 'in';
                $sign = $isIn ? '+' : '-';
                $amount = $sign.'Rp '.number_format((float) $row->amount, 0, ',', '.');

                return [
                    'id' => 'finance-'.$row->id,
                    'category' => 'finance',
                    'badge' => $isIn ? 'Kas Masuk' : 'Kas Keluar',
                    'variant' => $isIn ? 'success' : 'danger',
                    'icon' => $isIn ? 'arrow-down-left' : 'arrow-up-right',
                    'iconClass' => $isIn ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600',
                    'title' => ($isIn ? 'Pemasukan Kas ' : 'Pengeluaran Kas ').$amount,
                    'description' => $row->description ?: 'Transaksi kas tercatat.',
                    'actor' => $row->user?->name ?? 'Sistem',
                    'url' => route('finances.index'),
                    'urlLabel' => 'Lihat Kas',
                    'created_at' => $row->created_at,
                    'timestamp' => $row->created_at?->getTimestamp() ?? 0,
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function loadInventoryActivities(string $storeId, int $limit): Collection
    {
        return StockMovement::withoutGlobalScopes()
            ->with(['product:id,name,unit', 'user:id,name'])
            ->where('store_id', $storeId)
            ->latest('created_at')
            ->limit($limit)
            ->get()
            ->map(function (StockMovement $row): array {
                $productName = $row->product?->name ?? 'Produk';
                $unit = $row->product?->unit ?? 'pcs';
                $change = $row->stock_after - $row->stock_before;
                $qtySign = $change > 0 ? "+{$change}" : (string) $change;
                $desc = "Stok {$qtySign} {$unit} ({$row->stock_before} → {$row->stock_after})".($row->notes ? " — {$row->notes}" : '.');

                return [
                    'id' => 'stock-'.$row->id,
                    'category' => 'inventory',
                    'badge' => 'Inventaris',
                    'variant' => 'warning',
                    'icon' => 'package',
                    'iconClass' => 'bg-amber-50 text-amber-600',
                    'title' => "Mutasi Stok: {$productName}",
                    'description' => $desc,
                    'actor' => $row->user?->name ?? 'Sistem',
                    'url' => route('inventory.index'),
                    'urlLabel' => 'Lihat Produk',
                    'created_at' => $row->created_at,
                    'timestamp' => $row->created_at?->getTimestamp() ?? 0,
                ];
            });
    }
}
