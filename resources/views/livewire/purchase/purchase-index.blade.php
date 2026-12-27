<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pembelian & Kulakan Sparepart</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                href="{{ route('purchases.create') }}"
                variant="primary"
                icon="plus"
            >
                Buat PO Baru
            </x-button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 tabular-nums">
        <x-stat-card label="Total PO" :value="number_format($stats['total'])" />
        <x-stat-card label="Menunggu Barang" :value="number_format($stats['pending'])" />
        <x-stat-card label="Barang Diterima" :value="number_format($stats['received'])" />
        <x-stat-card label="Sisa Hutang PO" :value="'Rp ' . number_format($stats['total_debt'], 0, ',', '.')" />
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row gap-3 items-center justify-between">
            <div class="relative w-full lg:max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input
                    wire:key="purchases-search-input"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    autocomplete="off"
                    placeholder="Cari nomor PO, nama supplier..."
                    class="block w-full rounded-xl border border-slate-200 pl-10 pr-9 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
                @if ($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <select
                    wire:model.live="statusFilter"
                    class="flex-1 lg:flex-initial lg:w-48 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Status Barang</option>
                    <option value="pending">Menunggu Barang</option>
                    <option value="received">Barang Diterima</option>
                    <option value="cancelled">Dibatalkan</option>
                </select>

                <select
                    wire:model.live="paymentFilter"
                    class="flex-1 lg:flex-initial lg:w-48 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Status Bayar</option>
                    <option value="paid">Lunas</option>
                    <option value="partially_paid">Terbayar Sebagian</option>
                    <option value="unpaid">Belum Bayar</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Purchases Content -->
    @if ($purchases->isEmpty())
        <x-empty-state
            icon="shopping-bag"
            title="Belum ada transaksi pembelian"
            :description="$search || $statusFilter || $paymentFilter ? 'Tidak ada PO yang cocok dengan filter pencarian Anda.' : 'Buat Purchase Order (PO) untuk mencatat belanja stok sparepart dari supplier.'"
            :actionLabel="!$search && !$statusFilter && !$paymentFilter ? 'Buat PO Pertama' : null"
            :actionUrl="!$search && !$statusFilter && !$paymentFilter ? route('purchases.create') : null"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">No. PO & Tanggal</th>
                            <th class="py-3 px-5">Supplier</th>
                            <th class="py-3 px-5">Rincian Barang</th>
                            <th class="py-3 px-5 text-right">Total Tagihan</th>
                            <th class="py-3 px-5 text-center">Status Barang</th>
                            <th class="py-3 px-5 text-center">Pembayaran</th>
                            <th class="py-3 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach ($purchases as $item)
                            @php
                                $itemSummary = $item->items->map(fn ($row) => ($row->product?->name ?? '-') . ' × ' . $row->quantity)->implode(', ');
                            @endphp
                            <tr wire:key="purchase-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="font-semibold text-slate-900 block">#{{ $item->purchase_number }}</span>
                                    <span class="text-xs text-slate-400 font-normal block mt-0.5">{{ $item->purchase_date->format('d/m/Y') }}</span>
                                </td>

                                <td class="py-3.5 px-5 max-w-[200px]">
                                    <x-tooltip :text="$item->supplier?->name ?? ''">
                                        <span class="font-medium text-slate-800 truncate block">{{ $item->supplier?->name ?? '-' }}</span>
                                    </x-tooltip>
                                </td>

                                <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                    <x-tooltip :text="$itemSummary" class="max-w-[220px]">
                                        <span class="truncate block cursor-help">
                                            {{ $item->items->count() }} item{{ $item->items->isNotEmpty() ? ' · ' . ($item->items->first()->product?->name ?? '-') : '' }}
                                        </span>
                                    </x-tooltip>
                                </td>

                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <span class="font-semibold text-slate-900 block">Rp {{ number_format($item->total_amount, 0, ',', '.') }}</span>
                                    @if ($item->remaining_debt > 0)
                                        <span class="text-xs text-rose-600 font-normal block mt-0.5">
                                            Hutang: Rp {{ number_format($item->remaining_debt, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-xs text-emerald-600 font-normal block mt-0.5">Lunas</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    @if ($item->status === 'received')
                                        <x-badge variant="success" size="sm">Diterima</x-badge>
                                    @elseif ($item->status === 'cancelled')
                                        <x-badge variant="danger" size="sm">Dibatalkan</x-badge>
                                    @else
                                        <x-badge variant="warning" size="sm">Menunggu</x-badge>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    @if ($item->payment_status === 'paid')
                                        <x-badge variant="success" size="sm">Lunas</x-badge>
                                    @elseif ($item->payment_status === 'partially_paid')
                                        <x-badge variant="warning" size="sm">Sebagian</x-badge>
                                    @else
                                        <x-badge variant="danger" size="sm">Belum Bayar</x-badge>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-1.5">
                                        @if ($item->status === 'pending')
                                            <x-button
                                                type="button"
                                                variant="primary"
                                                size="sm"
                                                wire:click="confirmReceive('{{ $item->id }}')"
                                                wire:confirm="Konfirmasi bahwa barang dari supplier sudah tiba fisik dan tambahkan ke stok?"
                                            >
                                                Terima
                                            </x-button>
                                        @endif

                                        @if ($item->remaining_debt > 0 && $item->status !== 'cancelled')
                                            <x-button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                wire:click="openPayModal('{{ $item->id }}')"
                                            >
                                                Bayar
                                            </x-button>
                                        @endif

                                        @if ($item->status !== 'cancelled')
                                            <x-button
                                                type="button"
                                                variant="danger"
                                                size="sm"
                                                wire:click="cancelPurchaseOrder('{{ $item->id }}')"
                                                wire:confirm="Batalkan PO ini? Jika barang sudah pernah diterima, stok akan otomatis dikembalikan."
                                            >
                                                Batal
                                            </x-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List -->
        <div class="sm:hidden space-y-3">
            @foreach ($purchases as $item)
                <x-card wire:key="purchase-card-{{ $item->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="text-sm font-semibold text-slate-900">#{{ $item->purchase_number }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $item->supplier?->name ?? '-' }} · {{ $item->purchase_date->format('d/m/Y') }}</p>
                        </div>
                        @if ($item->status === 'received')
                            <x-badge variant="success" size="sm" class="shrink-0">Diterima</x-badge>
                        @elseif ($item->status === 'cancelled')
                            <x-badge variant="danger" size="sm" class="shrink-0">Dibatalkan</x-badge>
                        @else
                            <x-badge variant="warning" size="sm" class="shrink-0">Menunggu</x-badge>
                        @endif
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs tabular-nums">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Total ({{ $item->items->count() }} item)</span>
                            <span class="font-semibold text-slate-900">Rp {{ number_format($item->total_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Pembayaran</span>
                            @if ($item->remaining_debt > 0)
                                <span class="text-rose-600 font-medium">Hutang Rp {{ number_format($item->remaining_debt, 0, ',', '.') }}</span>
                            @else
                                <span class="text-emerald-600 font-medium">Lunas</span>
                            @endif
                        </div>
                    </div>

                    @if ($item->status !== 'cancelled')
                        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                            @if ($item->status === 'pending')
                                <x-button
                                    type="button"
                                    variant="primary"
                                    size="sm"
                                    wire:click="confirmReceive('{{ $item->id }}')"
                                    wire:confirm="Konfirmasi bahwa barang dari supplier sudah tiba fisik dan tambahkan ke stok?"
                                    class="flex-1"
                                >
                                    Terima
                                </x-button>
                            @endif
                            @if ($item->remaining_debt > 0)
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    wire:click="openPayModal('{{ $item->id }}')"
                                    class="flex-1"
                                >
                                    Bayar
                                </x-button>
                            @endif
                            <x-button
                                type="button"
                                variant="danger"
                                size="sm"
                                wire:click="cancelPurchaseOrder('{{ $item->id }}')"
                                wire:confirm="Batalkan PO ini? Jika barang sudah pernah diterima, stok akan otomatis dikembalikan."
                                class="flex-1"
                            >
                                Batal
                            </x-button>
                        </div>
                    @endif
                </x-card>
            @endforeach
        </div>

        @if ($purchases->hasPages())
            <div class="mt-4">
                {{ $purchases->links() }}
            </div>
        @endif
    @endif

    <!-- Modal: Record Supplier Payment -->
    @if ($showPayModal && $selectedPurchaseForPay)
        <div
            x-data
            @keydown.escape.window="$wire.set('showPayModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showPayModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Bayar Hutang Supplier</h2>
                        <p class="text-xs text-slate-500 mt-0.5">PO #{{ $selectedPurchaseForPay->purchase_number }} — {{ $selectedPurchaseForPay->supplier?->name }}</p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 flex justify-between items-center text-xs tabular-nums">
                        <span class="text-slate-600">Sisa Hutang Tagihan</span>
                        <span class="font-bold text-rose-600 text-sm">
                            Rp {{ number_format($selectedPurchaseForPay->remaining_debt, 0, ',', '.') }}
                        </span>
                    </div>

                    <form wire:submit="submitPayment" class="space-y-4">
                        <div>
                            <label for="pay_amt" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nominal Pembayaran (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                id="pay_amt"
                                wire:model="pay_amount"
                                min="1"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('pay_amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="pay_method" class="block text-sm font-semibold text-slate-800 mb-2">Metode</label>
                                <select
                                    id="pay_method"
                                    wire:model="pay_method"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="transfer">Transfer Bank</option>
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="qris">QRIS</option>
                                </select>
                            </div>

                            <div>
                                <label for="pay_ref" class="block text-sm font-semibold text-slate-800 mb-2">No. Bukti / Ref</label>
                                <input
                                    type="text"
                                    id="pay_ref"
                                    wire:model="pay_ref"
                                    placeholder="Contoh: TF-BCA-987"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showPayModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="submitPayment">
                                Simpan Pembayaran
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
