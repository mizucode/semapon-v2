<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Inventaris Sparepart & Aksesoris</h1>
        </div>
        @if (!$isTechnician)
            <div class="flex flex-wrap items-center gap-2.5">
                <x-button
                    href="{{ route('inventory.types') }}"
                    variant="outline"
                    icon="tag"
                >
                    Kelola Tipe
                </x-button>
                <x-button
                    href="{{ route('inventory.categories') }}"
                    variant="outline"
                    icon="folder-cog"
                >
                    Kelola Kategori
                </x-button>
                <x-button
                    type="button"
                    variant="primary"
                    icon="plus"
                    wire:click="openCreateModal"
                >
                    Tambah Produk
                </x-button>
            </div>
        @endif
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 tabular-nums">
        <x-stat-card label="Total Macam Item" :value="number_format($stats['total_items'])" />
        <x-stat-card
            label="Stok Menipis / Habis"
            :value="number_format($stats['low_stock_count'])"
            wire:click="$toggle('onlyLowStock')"
            class="cursor-pointer transition-all {{ $onlyLowStock ? 'border-rose-400! ring-2 ring-rose-100 bg-rose-50/30!' : 'hover:border-rose-200' }}"
            :description="$onlyLowStock ? 'Filter aktif (klik untuk reset)' : 'Klik untuk filter stok tipis'"
        />
        <x-stat-card label="Sparepart Servis" :value="number_format($stats['spareparts_count'])" />
        <x-stat-card label="Aksesoris & Lainnya" :value="number_format($stats['accessories_count'])" />
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row gap-3 items-center justify-between">
            <!-- Search -->
            <div class="relative w-full lg:max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input
                    wire:key="inventory-search-input"
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    autocomplete="off"
                    placeholder="Cari nama barang, SKU, kode barcode..."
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

            <!-- Filter Selects -->
            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <select
                    wire:model.live="typeFilter"
                    class="flex-1 lg:flex-initial lg:w-44 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Tipe</option>
                    @foreach ($availableTypes as $typeValue => $typeLabel)
                        <option value="{{ $typeValue }}">{{ $typeLabel }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="categoryFilter"
                    class="flex-1 lg:flex-initial lg:w-48 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @php
        $typeLabels = $availableTypes;
    @endphp

    <!-- Products Content -->
    @if ($products->isEmpty())
        <x-empty-state
            icon="package"
            title="Belum ada data barang"
            :description="$search || $typeFilter || $categoryFilter || $onlyLowStock
                ? 'Tidak ada barang yang cocok dengan filter pencarian Anda.'
                : ($isTechnician ? 'Belum ada data stok sparepart atau aksesoris yang tersedia.' : 'Tambahkan data sparepart atau aksesoris untuk mulai memantau stok inventaris toko.')"
            :actionLabel="!$isTechnician && !$search && !$typeFilter && !$categoryFilter && !$onlyLowStock ? 'Tambah Produk Pertama' : null"
            :actionClick="!$isTechnician && !$search && !$typeFilter && !$categoryFilter && !$onlyLowStock ? '$wire.openCreateModal()' : null"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nama Produk & Kode</th>
                            <th class="py-3 px-5">Tipe & Kategori</th>
                            @if (!$isTechnician)
                                <th class="py-3 px-5 text-right">Harga Modal</th>
                            @endif
                            <th class="py-3 px-5 text-right">Harga Jual</th>
                            <th class="py-3 px-5 text-center">Stok</th>
                            <th class="py-3 px-5 text-center">Status</th>
                            @if (!$isTechnician)
                                <th class="py-3 px-5 text-center">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach ($products as $item)
                            <tr wire:key="product-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 max-w-[240px] xl:max-w-xs">
                                    <x-tooltip :text="$item->name">
                                        <span class="font-semibold text-slate-900 text-sm truncate block">{{ $item->name }}</span>
                                    </x-tooltip>
                                    @if ($item->sku || $item->barcode)
                                        <span class="text-xs text-slate-400 font-normal block mt-0.5 truncate">
                                            {{ collect([$item->sku ? 'SKU: ' . $item->sku : null, $item->barcode ? 'Barcode: ' . $item->barcode : null])->filter()->implode(' · ') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="text-slate-800 font-medium block">
                                        {{ $typeLabels[$item->type] ?? ucfirst($item->type) }}
                                    </span>
                                    @if ($item->category)
                                        <span class="text-xs text-slate-400 font-normal block mt-0.5">{{ $item->category->name }}</span>
                                    @endif
                                </td>

                                @if (!$isTechnician)
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap font-normal text-slate-600">
                                        Rp {{ number_format($item->buy_price, 0, ',', '.') }}
                                    </td>
                                @endif

                                <td class="py-3.5 px-5 text-right whitespace-nowrap font-semibold text-slate-900">
                                    Rp {{ number_format($item->sell_price, 0, ',', '.') }}
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    @if ($item->isLowStock())
                                        <x-badge variant="danger" size="sm">
                                            {{ $item->stock }} {{ $item->unit }}
                                        </x-badge>
                                    @else
                                        <span class="font-normal text-slate-700">
                                            {{ $item->stock }} {{ $item->unit }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <x-badge :variant="$item->is_active ? 'success' : 'slate'" size="sm">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>

                                @if (!$isTechnician)
                                    <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center justify-center gap-2">
                                            <x-button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                wire:click="openStockAdjustModal('{{ $item->id }}')"
                                            >
                                                Atur Stok
                                            </x-button>
                                            <x-button
                                                type="button"
                                                variant="primary"
                                                size="sm"
                                                wire:click="openEditModal('{{ $item->id }}')"
                                            >
                                                Edit
                                            </x-button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List -->
        <div class="sm:hidden space-y-3">
            @foreach ($products as $item)
                <x-card wire:key="product-card-{{ $item->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <x-tooltip :text="$item->name">
                                <h3 class="text-sm font-semibold text-slate-900 truncate">{{ $item->name }}</h3>
                            </x-tooltip>
                            <p class="text-xs text-slate-400 mt-0.5">
                                {{ $typeLabels[$item->type] ?? ucfirst($item->type) }}{{ $item->category ? ' · ' . $item->category->name : '' }}
                            </p>
                        </div>
                        <x-badge :variant="$item->is_active ? 'success' : 'slate'" size="sm" class="shrink-0">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs tabular-nums">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Harga Jual</span>
                            <span class="font-semibold text-slate-900">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                        </div>
                        @if (!$isTechnician)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Harga Modal</span>
                                <span class="text-slate-600">Rp {{ number_format($item->buy_price, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Stok</span>
                            @if ($item->isLowStock())
                                <x-badge variant="danger" size="sm">{{ $item->stock }} {{ $item->unit }}</x-badge>
                            @else
                                <span class="text-slate-700">{{ $item->stock }} {{ $item->unit }}</span>
                            @endif
                        </div>
                    </div>

                    @if (!$isTechnician)
                        <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2.5">
                            <x-button
                                type="button"
                                variant="outline"
                                wire:click="openStockAdjustModal('{{ $item->id }}')"
                                class="w-full"
                            >
                                Atur Stok
                            </x-button>
                            <x-button
                                type="button"
                                variant="primary"
                                wire:click="openEditModal('{{ $item->id }}')"
                                class="w-full"
                            >
                                Edit
                            </x-button>
                        </div>
                    @endif
                </x-card>
            @endforeach
        </div>

        @if ($products->hasPages())
            <div class="mt-4">
                {{ $products->links() }}
            </div>
        @endif
    @endif

    <!-- Modal: Add / Edit Product -->
    @if (!$isTechnician && $showProductModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showProductModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showProductModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-2xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ $isEditing ? 'Edit Data Produk' : 'Tambah Produk Baru' }}
                        </h2>
                    </div>

                    <form wire:submit="saveProduct" class="space-y-4">
                        <div>
                            <label for="p_name" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nama Barang / Sparepart <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="p_name"
                                wire:model="name"
                                required
                                placeholder="Contoh: LCD iPhone 11 Original OLED"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="p_type" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Tipe Produk <span class="text-rose-500">*</span>
                                </label>
                                <select
                                    id="p_type"
                                    wire:model="type"
                                    required
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    @foreach ($availableTypes as $typeValue => $typeLabel)
                                        <option value="{{ $typeValue }}">{{ $typeLabel }}</option>
                                    @endforeach
                                </select>
                                @error('type') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="p_cat" class="block text-sm font-semibold text-slate-800 mb-2">Kategori</label>
                                <select
                                    id="p_cat"
                                    wire:model="category_id"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="">-- Tanpa Kategori --</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="p_sku" class="block text-sm font-semibold text-slate-800 mb-2">Kode SKU</label>
                                <input
                                    type="text"
                                    id="p_sku"
                                    wire:model="sku"
                                    placeholder="LCD-IP11-OLED"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('sku') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="p_barcode" class="block text-sm font-semibold text-slate-800 mb-2">Kode Barcode</label>
                                <input
                                    type="text"
                                    id="p_barcode"
                                    wire:model="barcode"
                                    placeholder="899123456789"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('barcode') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="p_buy" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Harga Modal / Beli (Rp) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    id="p_buy"
                                    wire:model="buy_price"
                                    min="0"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('buy_price') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="p_sell" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Harga Jual (Rp) <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    type="number"
                                    id="p_sell"
                                    wire:model="sell_price"
                                    min="0"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('sell_price') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 {{ $isEditing ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }} gap-4">
                            @if (!$isEditing)
                                <div>
                                    <label for="p_stock" class="block text-sm font-semibold text-slate-800 mb-2">Stok Awal</label>
                                    <input
                                        type="number"
                                        id="p_stock"
                                        wire:model="stock"
                                        min="0"
                                        class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                    >
                                    @error('stock') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div>
                                <label for="p_min_stock" class="block text-sm font-semibold text-slate-800 mb-2">Batas Minimum</label>
                                <input
                                    type="number"
                                    id="p_min_stock"
                                    wire:model="min_stock"
                                    min="0"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('min_stock') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="p_unit" class="block text-sm font-semibold text-slate-800 mb-2">Satuan</label>
                                <input
                                    type="text"
                                    id="p_unit"
                                    wire:model="unit"
                                    placeholder="pcs"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('unit') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="inline-flex items-center gap-2.5 text-sm cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="is_active"
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                >
                                <span class="text-slate-700 font-medium">Barang Aktif (Dapat digunakan dalam order & POS)</span>
                            </label>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showProductModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="saveProduct">
                                Simpan Produk
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Quick Stock Adjustment / Stock-In -->
    @if (!$isTechnician && $showStockAdjustModal && $selectedProductForStock)
        <div
            x-data
            @keydown.escape.window="$wire.set('showStockAdjustModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showStockAdjustModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Atur Stok Barang</h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $selectedProductForStock->name }}</p>
                    </div>

                    <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 flex justify-between items-center text-xs tabular-nums">
                        <span class="text-slate-600">Sisa Stok Saat Ini</span>
                        <span class="font-bold text-slate-900 text-sm">
                            {{ $selectedProductForStock->stock }} {{ $selectedProductForStock->unit }}
                        </span>
                    </div>

                    <form wire:submit="submitStockAdjustment" class="space-y-4">
                        <div>
                            <label for="a_type" class="block text-sm font-semibold text-slate-800 mb-2">Jenis Operasi Stok</label>
                            <select
                                id="a_type"
                                wire:model.live="adjust_type"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                                <option value="in">Stok Masuk (+ Tambah Stok)</option>
                                <option value="out">Stok Keluar (- Kurang Stok)</option>
                                <option value="adjustment">Stok Opname (Set Stok Fisik Baru)</option>
                            </select>
                        </div>

                        <div>
                            <label for="a_qty" class="block text-sm font-semibold text-slate-800 mb-2">
                                {{ $adjust_type === 'adjustment' ? 'Jumlah Stok Fisik Riil' : 'Jumlah Unit' }} <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                id="a_qty"
                                wire:model="adjust_quantity"
                                min="1"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('adjust_quantity') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="a_notes" class="block text-sm font-semibold text-slate-800 mb-2">Catatan / Alasan</label>
                            <input
                                type="text"
                                id="a_notes"
                                wire:model="adjust_notes"
                                placeholder="Contoh: Pembelian supplier, retur rusak, opname bulanan..."
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showStockAdjustModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="submitStockAdjustment">
                                Simpan Perubahan
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
