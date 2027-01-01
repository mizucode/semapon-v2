<?php

namespace App\Livewire\Order;

use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceOrder;
use App\Models\TechnicianProfile;
use App\Services\FinanceService;
use App\Services\ImageOptimizer;
use App\Services\InventoryService;
use App\Services\TenantContext;
use App\Traits\Livewire\Concerns\ChecksPlanAccess;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class OrderDetail extends Component
{
    use ChecksPlanAccess;
    use WithFileUploads;

    public ServiceOrder $order;

    // Modals
    public bool $showAddItemModal = false;

    public bool $showPaymentModal = false;

    public bool $showPaymentHistoryModal = false;

    public bool $showAssignTechModal = false;

    public bool $showUpdateStatusModal = false;

    // Status update fields
    public string $new_status = '';

    public string $status_notes = '';

    public const PAYMENT_METHODS = [
        'cash' => [
            'label' => 'Tunai (Cash)',
            'short' => 'Tunai',
            'description' => 'Pembayaran uang tunai langsung di kasir',
        ],
        'qris' => [
            'label' => 'QRIS',
            'short' => 'QRIS',
            'description' => 'Scan QRIS semua m-banking & e-wallet',
        ],
        'transfer' => [
            'label' => 'Transfer Bank',
            'short' => 'Transfer',
            'description' => 'BCA, BRI, BNI, Mandiri, atau bank lainnya',
        ],
        'debit' => [
            'label' => 'Kartu Debit (EDC)',
            'short' => 'Debit',
            'description' => 'Gesek / tap kartu debit via mesin EDC',
        ],
        'credit' => [
            'label' => 'Kartu Kredit (EDC)',
            'short' => 'Kredit',
            'description' => 'Pembayaran kartu kredit via mesin EDC',
        ],
        'va' => [
            'label' => 'Virtual Account',
            'short' => 'VA',
            'description' => 'Pembayaran melalui nomor Virtual Account',
        ],
        'gopay' => [
            'label' => 'GoPay',
            'short' => 'GoPay',
            'description' => 'Transfer langsung ke akun GoPay toko',
        ],
        'ovo' => [
            'label' => 'OVO',
            'short' => 'OVO',
            'description' => 'Transfer langsung ke akun OVO toko',
        ],
        'dana' => [
            'label' => 'DANA',
            'short' => 'DANA',
            'description' => 'Transfer langsung ke akun DANA toko',
        ],
        'shopeepay' => [
            'label' => 'ShopeePay',
            'short' => 'ShopeePay',
            'description' => 'Transfer langsung ke akun ShopeePay toko',
        ],
        'linkaja' => [
            'label' => 'LinkAja',
            'short' => 'LinkAja',
            'description' => 'Transfer langsung ke akun LinkAja toko',
        ],
        'other' => [
            'label' => 'Lainnya',
            'short' => 'Lainnya',
            'description' => 'Metode pembayaran lain (tulis detail di catatan)',
        ],
    ];

    public const ACTIVE_STATUSES = [
        'received',
        'diagnosing',
        'waiting_approval',
        'in_progress',
        'waiting_parts',
        'testing',
        'unrepairable',
        'ready_for_pickup',
    ];

    public const TERMINAL_STATUSES = [
        'completed',
        'cancelled',
    ];

    public const STATUS_OPTIONS = [
        'received' => [
            'label' => 'Menunggu Diagnosa',
            'badge' => 'Menunggu Diagnosa',
            'color' => 'blue',
            'description' => 'Unit baru masuk bengkel dan menunggu giliran diagnosa oleh teknisi.',
        ],
        'diagnosing' => [
            'label' => 'Sedang Diagnosa / Pemeriksaan',
            'badge' => 'Sedang Diagnosa',
            'color' => 'purple',
            'description' => 'Teknisi sedang membongkar dan memeriksa sumber kerusakan.',
        ],
        'waiting_approval' => [
            'label' => 'Tunggu Konfirmasi Biaya',
            'badge' => 'Tunggu Konfirmasi',
            'color' => 'amber',
            'description' => 'Hasil diagnosa selesai, menunggu persetujuan biaya dari pelanggan.',
        ],
        'in_progress' => [
            'label' => 'Dalam Pengerjaan Servis',
            'badge' => 'Dalam Pengerjaan',
            'color' => 'indigo',
            'description' => 'Teknisi aktif melakukan perbaikan atau pergantian sparepart.',
        ],
        'waiting_parts' => [
            'label' => 'Menunggu Sparepart',
            'badge' => 'Menunggu Sparepart',
            'color' => 'orange',
            'description' => 'Pengerjaan dijeda menunggu ketersediaan atau pesanan suku cadang.',
        ],
        'testing' => [
            'label' => 'Pengujian Fungsi (QC)',
            'badge' => 'Pengujian (QC)',
            'color' => 'violet',
            'description' => 'Perbaikan selesai, sedang dilakukan checklist uji fungsi gadget.',
        ],
        'ready_for_pickup' => [
            'label' => 'Siap Diambil Pelanggan',
            'badge' => 'Siap Diambil',
            'color' => 'sky',
            'description' => 'Gadget sudah selesai diuji dan siap diserahkan kepada pelanggan.',
        ],
        'completed' => [
            'label' => 'Selesai & Unit Diambil',
            'badge' => 'Selesai',
            'color' => 'emerald',
            'description' => 'Unit telah diserahkan kembali dan diambil oleh pelanggan.',
        ],
        'unrepairable' => [
            'label' => 'Tidak Bisa Diperbaiki (Gagal)',
            'badge' => 'Tidak Bisa Diperbaiki',
            'color' => 'rose',
            'description' => 'Kerusakan parah/IC dead dan tidak memungkinkan untuk diperbaiki.',
        ],
        'cancelled' => [
            'label' => 'Dibatalkan Pelanggan',
            'badge' => 'Dibatalkan',
            'color' => 'slate',
            'description' => 'Perbaikan dibatalkan atas permintaan pelanggan atau alasan lain.',
        ],
    ];

    // Item form fields
    public string $add_item_tab = 'service'; // 'service' or 'sparepart'

    public ?string $selected_service_id = null;

    public ?string $selected_product_id = null;

    public int $part_quantity = 1;

    public string $part_search = '';

    public string $item_name = '';

    public float $item_price = 0;

    // Payment fields
    public float $payment_amount = 0;

    public string $payment_method = ''; // cash, transfer, qris, etc.

    public string $payment_notes = '';

    public array $extraProofs = [];

    public mixed $payment_proof = null;

    public ?string $editing_payment_id = null;

    public ?string $existing_payment_proof_path = null;

    public bool $remove_existing_payment_proof = false;

    // Assign technician
    public ?string $assigned_technician_id = null;

    public function mount(string $id): void
    {
        $this->order = ServiceOrder::with([
            'customer',
            'device',
            'technician',
            'items.service',
            'items.orderPart.product',
            'histories.user',
            'payments.user',
        ])->findOrFail($id);

        if (app(TenantContext::class)->isTechnician() && $this->order->technician_id !== Auth::id()) {
            abort(403, 'Order servis ini tidak ditugaskan kepada Anda.');
        }

        $this->assigned_technician_id = $this->order->technician_id;
        $this->payment_amount = $this->order->remaining_balance;
    }

    public function isTerminalStatus(?string $status = null): bool
    {
        return in_array($status ?? $this->order->status, self::TERMINAL_STATUSES, true);
    }

    public function isBackwardStatusChange(string $fromStatus, string $toStatus): bool
    {
        if ($fromStatus === $toStatus) {
            return false;
        }

        if ($this->isTerminalStatus($fromStatus)) {
            return true;
        }

        $fromIndex = array_search($fromStatus, self::ACTIVE_STATUSES, true);
        $toIndex = array_search($toStatus, self::ACTIVE_STATUSES, true);

        if ($fromIndex !== false && $toIndex !== false) {
            return $toIndex < $fromIndex;
        }

        return false;
    }

    public function advanceStatus(string $newStatus, ?string $notes = null): void
    {
        $this->order->updateStatus($newStatus, $notes, Auth::id());
        $this->order->load([
            'customer',
            'device',
            'technician',
            'items.service',
            'items.orderPart.product',
            'histories.user',
        ]);

        $badge = self::STATUS_OPTIONS[$newStatus]['badge'] ?? ucfirst(str_replace('_', ' ', $newStatus));

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Status Diperbarui',
            'message' => "Status order kini: {$badge}",
        ]);
    }

    public function openUpdateStatusModal(?string $targetStatus = null): void
    {
        $this->new_status = $targetStatus ?? $this->order->status;
        $this->status_notes = '';
        $this->resetValidation();
        $this->showUpdateStatusModal = true;
    }

    public function updateStatusWithNotes(): void
    {
        $isBackwardOrReopen = $this->isBackwardStatusChange($this->order->status, $this->new_status);

        $this->validate([
            'new_status' => ['required', 'string', 'in:'.implode(',', array_keys(self::STATUS_OPTIONS))],
            'status_notes' => $isBackwardOrReopen
                ? ['required', 'string', 'min:3', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ], [
            'status_notes.required' => 'Alasan wajib diisi saat mengembalikan status ke tahap sebelumnya atau membuka kembali order.',
            'status_notes.min' => 'Alasan minimal 3 karakter.',
        ]);

        $this->advanceStatus($this->new_status, $this->status_notes ?: null);
        $this->showUpdateStatusModal = false;
        $this->reset(['new_status', 'status_notes']);
    }

    public function openAddItemModal(): void
    {
        $this->add_item_tab = 'service';
        $this->reset([
            'selected_service_id',
            'selected_product_id',
            'part_search',
            'item_name',
            'item_price',
        ]);
        $this->part_quantity = 1;
        $this->resetValidation();
        $this->showAddItemModal = true;
    }

    public function setAddItemTab(string $tab): void
    {
        $this->add_item_tab = in_array($tab, ['service', 'sparepart'], true) ? $tab : 'service';
        $this->reset([
            'selected_service_id',
            'selected_product_id',
            'part_search',
            'item_name',
            'item_price',
        ]);
        $this->part_quantity = 1;
        $this->resetValidation();
    }

    protected function recalculateDraftItem(): void
    {
        if ($this->add_item_tab === 'sparepart') {
            $product = $this->selected_product_id
                ? Product::find($this->selected_product_id)
                : null;

            $qty = max(1, (int) $this->part_quantity);
            if ($product && $product->stock > 0 && $qty > $product->stock) {
                $qty = $product->stock;
            }
            $this->part_quantity = $qty;

            if ($product) {
                $this->item_name = $qty > 1
                    ? "{$product->name} ({$qty} {$product->unit})"
                    : $product->name;
                $this->item_price = (float) $product->sell_price * $qty;
            } else {
                $this->item_name = '';
                $this->item_price = 0.0;
            }

            return;
        }

        $service = $this->selected_service_id
            ? Service::find($this->selected_service_id)
            : null;

        if ($service) {
            $this->item_name = $service->name;
            $this->item_price = (float) $service->price;
        } else {
            $this->item_name = '';
            $this->item_price = 0.0;
        }
    }

    public function onServiceSelected(): void
    {
        $this->recalculateDraftItem();
    }

    public function updatedSelectedServiceId(): void
    {
        $this->recalculateDraftItem();
    }

    public function selectCatalogService(?string $serviceId = null): void
    {
        $this->add_item_tab = 'service';
        $this->selected_product_id = null;
        $this->selected_service_id = $serviceId ?: null;
        $this->recalculateDraftItem();
        $this->resetValidation(['item_name', 'item_price']);
    }

    public function selectSparepart(?string $productId = null): void
    {
        $this->add_item_tab = 'sparepart';
        $this->selected_service_id = null;
        $this->selected_product_id = $productId ?: null;
        $this->part_quantity = 1;
        $this->part_search = '';
        $this->recalculateDraftItem();
        $this->resetValidation(['selected_product_id', 'part_quantity', 'item_name', 'item_price']);
    }

    public function updatedPartQuantity(): void
    {
        $this->recalculateDraftItem();
    }

    public function incrementPartQuantity(): void
    {
        $this->part_quantity = max(1, $this->part_quantity + 1);
        $this->recalculateDraftItem();
    }

    public function decrementPartQuantity(): void
    {
        $this->part_quantity = max(1, $this->part_quantity - 1);
        $this->recalculateDraftItem();
    }

    public function addItem(InventoryService $inventoryService): void
    {
        $isSparepartTab = $this->add_item_tab === 'sparepart';

        $this->validate([
            'item_name' => ['required', 'string', 'max:255'],
            'item_price' => ['required', 'numeric', 'min:0'],
            'selected_product_id' => $isSparepartTab ? ['required', 'exists:products,id'] : ['nullable'],
            'part_quantity' => $isSparepartTab ? ['required', 'integer', 'min:1'] : ['nullable', 'integer', 'min:1'],
        ], [
            'item_name.required' => $isSparepartTab ? 'Nama sparepart wajib diisi.' : 'Nama jasa atau layanan wajib diisi.',
            'item_price.required' => 'Nominal biaya wajib diisi.',
            'item_price.min' => 'Nominal biaya tidak boleh negatif.',
            'selected_product_id.required' => 'Pilih sparepart dari inventaris terlebih dahulu.',
            'part_quantity.min' => 'Jumlah sparepart minimal 1.',
        ]);

        try {
            DB::transaction(function () use ($inventoryService, $isSparepartTab) {
                $this->order = $this->order->lockedForUpdate();
                $this->order->ensureItemsEditable();
                $orderPart = null;

                if ($isSparepartTab && $this->selected_product_id) {
                    $product = Product::findOrFail($this->selected_product_id);
                    $orderPart = $inventoryService->deductPartForOrderItem(
                        $this->order,
                        $product,
                        $this->part_quantity,
                        Auth::id()
                    );
                }

                $this->order->items()->create([
                    'store_id' => $this->order->store_id,
                    'service_id' => $isSparepartTab ? null : ($this->selected_service_id ?: null),
                    'service_order_part_id' => $orderPart?->id,
                    'name' => trim($this->item_name),
                    'price' => $this->item_price,
                    'technician_id' => $this->order->technician_id,
                ]);

                $this->order->recalculateItems();
            });
        } catch (Exception $e) {
            $this->addError('selected_product_id', $e->getMessage());

            return;
        }

        $savedItemName = trim($this->item_name);
        $this->showAddItemModal = false;
        $this->order->load(['items.service', 'items.orderPart.product']);
        $this->payment_amount = $this->order->remaining_balance;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Biaya Ditambahkan',
            'message' => "Item '{$savedItemName}' berhasil ditambahkan ke rincian biaya.",
        ]);
    }

    public function removeItem(string $itemId, InventoryService $inventoryService): void
    {
        DB::transaction(function () use ($itemId, $inventoryService) {
            $this->order = $this->order->lockedForUpdate();
            $this->order->ensureItemsEditable();
            $item = $this->order->items()->with('orderPart')->findOrFail($itemId);

            if ($item->orderPart) {
                $inventoryService->returnPartFromOrder($item->orderPart, Auth::id());
            }

            $item->delete();

            $this->order->recalculateItems();
        });

        $this->order->load(['items.service', 'items.orderPart.product']);
        $this->payment_amount = $this->order->remaining_balance;

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Item Dihapus',
            'message' => 'Rincian biaya berhasil diperbarui.',
        ]);
    }

    public function openNewPaymentModal(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->editing_payment_id = null;
        $this->payment_amount = 0;
        $this->payment_method = '';
        $this->payment_notes = '';
        $this->extraProofs = [];
        $this->payment_proof = null;
        $this->existing_payment_proof_path = null;
        $this->remove_existing_payment_proof = false;
        $this->resetErrorBag(['payment_amount', 'payment_method', 'payment_notes', 'payment_proof']);
        $this->showPaymentModal = true;
    }

    public function editPayment(string $paymentId): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $payment = $this->order->payments()->findOrFail($paymentId);
        if ($payment->status !== 'success') {
            return;
        }

        $this->editing_payment_id = $payment->id;
        $this->payment_amount = (float) $payment->amount;
        $this->payment_method = array_key_exists($payment->payment_method, self::PAYMENT_METHODS)
            ? $payment->payment_method
            : 'other';
        $this->payment_notes = (string) ($payment->notes ?? '');
        $this->extraProofs = [];
        $this->payment_proof = null;
        $this->existing_payment_proof_path = $payment->proof_path;
        $this->remove_existing_payment_proof = false;
        $this->resetErrorBag(['payment_amount', 'payment_method', 'payment_notes', 'payment_proof']);
        $this->showPaymentModal = true;
    }

    public function removePaymentProof(): void
    {
        $this->extraProofs = [];
        $this->payment_proof = null;
        if ($this->editing_payment_id) {
            $this->existing_payment_proof_path = null;
            $this->remove_existing_payment_proof = true;
        }
        $this->resetErrorBag('payment_proof');
    }

    public function recordPayment(FinanceService $financeService): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $this->validate([
            'payment_amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'string', Rule::in(array_keys(self::PAYMENT_METHODS))],
            'payment_notes' => ['nullable', 'string', 'max:500'],
            'payment_proof' => ['nullable', 'image', 'max:5120'],
            'extraProofs.*' => ['image', 'max:5120'],
        ]);

        $methodLabel = self::PAYMENT_METHODS[$this->payment_method]['label'] ?? $this->payment_method;
        $noteText = $this->payment_notes ? " - Catatan: {$this->payment_notes}" : '';

        try {
            [$toastTitle, $toastMessage] = DB::transaction(function () use ($financeService, $methodLabel, $noteText): array {
                $this->order = $this->order->lockedForUpdate();
                $payment = $this->editing_payment_id
                    ? $this->order->payments()->lockForUpdate()->findOrFail($this->editing_payment_id)
                    : null;
                $proofs = $this->remove_existing_payment_proof ? [] : ($payment?->proofPaths() ?? []);
                $uploads = array_values(array_filter([$this->payment_proof, ...$this->extraProofs]));
                if ($uploads) {
                    $count = count($proofs) + count($uploads);
                    $this->checkQuota($this->order->store, 'payment_proofs', $count);
                    $others = $this->order->payments()->where('status', 'success')
                        ->when($payment, fn ($query) => $query->whereKeyNot($payment->id))
                        ->get()->sum(fn ($other): int => count($other->proofPaths()));
                    $this->checkQuota($this->order->store, 'order_proofs', $count + $others);
                    foreach ($uploads as $upload) {
                        $proofs[] = ImageOptimizer::optimizeAndStore($upload, 'payments/'.$this->order->store_id, 'public');
                    }
                }
                $proofPath = array_shift($proofs);
                if ($payment) {
                    $financeService->updateOrderPayment(
                        payment: $payment,
                        amount: (float) $this->payment_amount,
                        method: $this->payment_method,
                        notes: $this->payment_notes ?: null,
                        proofPath: $proofPath,
                        removeProof: $this->remove_existing_payment_proof,
                    );

                    $this->order->histories()->create([
                        'store_id' => $this->order->store_id,
                        'user_id' => Auth::id(),
                        'from_status' => $this->order->status,
                        'to_status' => $this->order->status,
                        'notes' => 'Koreksi pembayaran: Rp '.number_format($this->payment_amount, 0, ',', '.')." ({$methodLabel}){$noteText}.",
                    ]);

                    $toastTitle = 'Pembayaran Diperbarui';
                    $toastMessage = 'Perubahan data pembayaran berhasil disimpan.';
                } else {
                    $payment = $financeService->recordOrderPayment(
                        order: $this->order,
                        amount: (float) $this->payment_amount,
                        method: $this->payment_method,
                        userId: Auth::id(),
                        notes: $this->payment_notes ?: null,
                        proofPath: $proofPath,
                    );

                    $this->order->histories()->create([
                        'store_id' => $this->order->store_id,
                        'user_id' => Auth::id(),
                        'from_status' => $this->order->status,
                        'to_status' => $this->order->status,
                        'notes' => 'Pembayaran diterima: Rp '.number_format($this->payment_amount, 0, ',', '.')." ({$methodLabel}){$noteText}.",
                    ]);

                    $toastTitle = 'Pembayaran Dicatat';
                    $toastMessage = 'Penerimaan pembayaran kasir berhasil dibukukan.';
                }

                if ($uploads || $this->remove_existing_payment_proof) {
                    $payment->update(['additional_proofs' => $proofs]);
                }

                return [$toastTitle, $toastMessage];
            }, 3);
        } catch (\DomainException $error) {
            $this->addError('payment_amount', $error->getMessage());

            return;
        }

        $this->showPaymentModal = false;
        $this->editing_payment_id = null;
        $this->existing_payment_proof_path = null;
        $this->remove_existing_payment_proof = false;
        $this->payment_notes = '';
        $this->extraProofs = [];
        $this->payment_proof = null;
        $this->order->refresh();
        $this->order->load(['payments.user', 'histories.user']);
        $this->payment_amount = $this->order->remaining_balance;

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => $toastTitle,
            'message' => $toastMessage,
        ]);
    }

    public function voidPayment(string $paymentId, FinanceService $financeService): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        try {
            DB::transaction(function () use ($paymentId, $financeService): void {
                $this->order = $this->order->lockedForUpdate();
                $payment = $this->order->payments()->lockForUpdate()->findOrFail($paymentId);
                if ($payment->status !== 'success') {
                    return;
                }

                $amountFormatted = number_format((float) $payment->amount, 0, ',', '.');
                $financeService->voidPayment($payment, Auth::id(), 'Dibatalkan oleh kasir');

                $this->order->histories()->create([
                    'store_id' => $this->order->store_id,
                    'user_id' => Auth::id(),
                    'from_status' => $this->order->status,
                    'to_status' => $this->order->status,
                    'notes' => "Pembayaran dibatalkan: Rp {$amountFormatted}.",
                ]);

            }, 3);
        } catch (\DomainException $error) {
            $this->dispatch('toast', ['type' => 'error', 'title' => 'Pembatalan gagal', 'message' => $error->getMessage()]);

            return;
        }

        $this->order->refresh();
        $this->order->load(['payments.user', 'histories.user']);
        $this->payment_amount = $this->order->remaining_balance;

        $this->dispatch('toast', [
            'type' => 'info',
            'title' => 'Pembayaran Dibatalkan',
            'message' => 'Catatan pembayaran telah dibatalkan dan saldo tagihan disesuaikan.',
        ]);
    }

    public function assignTechnician(): void
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        DB::transaction(function (): void {
            $this->order = $this->order->lockedForUpdate();
            if (in_array($this->order->status, ['completed', 'picked_up'], true)) {
                throw ValidationException::withMessages(['assigned_technician_id' => 'Buka kembali order sebelum mengubah teknisi.']);
            }
            $this->order->update([
                'technician_id' => $this->assigned_technician_id ?: null,
            ]);

            $techName = $this->order->technician?->name ?? 'Antrean Terbuka';

            $this->order->histories()->create([
                'store_id' => $this->order->store_id,
                'user_id' => Auth::id(),
                'from_status' => $this->order->status,
                'to_status' => $this->order->status,
                'notes' => "Penugasan teknisi diubah ke: {$techName}.",
            ]);

        });

        $this->showAssignTechModal = false;
        $this->order->load('technician');

        $this->dispatch('toast', [
            'type' => 'success',
            'title' => 'Teknisi Ditugaskan',
            'message' => "Order #{$this->order->order_number} ditugaskan kepada {$techName}.",
        ]);
    }

    public function deleteOrder(InventoryService $inventoryService): mixed
    {
        abort_if(app(TenantContext::class)->isTechnician(), 403);

        $orderNumber = $this->order->order_number;

        DB::transaction(function () use ($inventoryService) {
            $this->order = $this->order->lockedForUpdate();
            foreach ($this->order->parts()->orderBy('product_id')->get() as $part) {
                $inventoryService->returnPartFromOrder($part, Auth::id());
            }

            $this->order->reverseCommission();
            $this->order->delete();
        });

        session()->flash('success', "Order #{$orderNumber} berhasil dihapus.");

        return $this->redirect(route('orders.index'), navigate: true);
    }

    public function render()
    {
        $this->order->loadMissing([
            'customer',
            'device',
            'technician',
            'items.service',
            'items.orderPart.product',
            'histories.user',
            'payments.user',
        ]);

        $isTechnician = app(TenantContext::class)->isTechnician();
        $canPrint = ! $isTechnician
            || (TechnicianProfile::where('user_id', Auth::id())->first()?->canAccessMenu('print_receipt') ?? false);

        $availableServices = $this->showAddItemModal && $this->add_item_tab === 'service'
            ? Service::where('is_active', true)->get()
            : collect();

        $availableProducts = $this->showAddItemModal && $this->add_item_tab === 'sparepart'
            ? Product::where('is_active', true)
                ->where('stock', '>', 0)
                ->when($this->part_search, function ($query) {
                    $search = trim($this->part_search);
                    $query->where(function ($sub) use ($search) {
                        $sub->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    });
                })
                ->orderBy('name')
                ->limit(50)
                ->get()
            : collect();

        $selectedProduct = $this->showAddItemModal && $this->add_item_tab === 'sparepart' && $this->selected_product_id
            ? Product::find($this->selected_product_id)
            : null;

        $technicians = $this->showAssignTechModal && ! $isTechnician
            ? TechnicianProfile::with('user')->get()
            : collect();

        $isCurrentStatusTerminal = $this->isTerminalStatus();
        $isBackwardOrReopen = $this->new_status !== ''
            ? $this->isBackwardStatusChange($this->order->status, $this->new_status)
            : false;

        return view('livewire.order.order-detail', [
            'isTechnician' => $isTechnician,
            'canPrint' => $canPrint,
            'isCurrentStatusTerminal' => $isCurrentStatusTerminal,
            'isBackwardOrReopen' => $isBackwardOrReopen,
            'activeStatusKeys' => self::ACTIVE_STATUSES,
            'terminalStatusKeys' => self::TERMINAL_STATUSES,
            'availableServices' => $availableServices,
            'availableProducts' => $availableProducts,
            'selectedProduct' => $selectedProduct,
            'technicians' => $technicians,
            'statusOptions' => self::STATUS_OPTIONS,
            'statusLabels' => collect(self::STATUS_OPTIONS)->mapWithKeys(fn ($opt, $k) => [$k => $opt['badge']])->all(),
            'paymentMethods' => self::PAYMENT_METHODS,
        ])->layoutData([
            'title' => "Order {$this->order->order_number}",
            'breadcrumbs' => [
                ['label' => 'Order Servis', 'url' => route('orders.index')],
                ['label' => $this->order->order_number],
            ],
        ]);
    }
}
