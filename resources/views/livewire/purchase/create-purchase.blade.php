<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Buat Purchase Order (PO)</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                href="{{ route('purchases.index') }}"
                variant="outline"
                icon="arrow-left"
            >
                Kembali
            </x-button>
        </div>
    </div>

    <form wire:submit="savePurchase">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <!-- Left Column: Supplier & Items -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Supplier Info -->
                <x-card title="Informasi Supplier">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="po_supplier" class="block text-sm font-semibold text-slate-800 mb-2">
                                Pilih Supplier <span class="text-rose-500">*</span>
                            </label>
                            <select
                                id="po_supplier"
                                wire:model="selected_supplier_id"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                                <option value="">-- Pilih Mitra Supplier --</option>
                                @foreach ($suppliers as $sup)
                                    <option value="{{ $sup->id }}">{{ $sup->name }}{{ $sup->contact_person ? ' (' . $sup->contact_person . ')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('selected_supplier_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="po_notes" class="block text-sm font-semibold text-slate-800 mb-2">Catatan PO (Opsional)</label>
                            <input
                                type="text"
                                id="po_notes"
                                wire:model="purchase_notes"
                                placeholder="Contoh: Estimasi tiba besok sore..."
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                        </div>
                    </div>
                </x-card>

                <!-- Purchase Items -->
                <x-card title="Daftar Produk yang Dibeli">
                    <x-slot:action>
                        <x-button
                            type="button"
                            variant="outline"
                            size="sm"
                            icon="plus"
                            wire:click="addItemRow"
                        >
                            Tambah Baris
                        </x-button>
                    </x-slot:action>

                    <div class="space-y-3">
                        <!-- Column Labels (Desktop) -->
                        <div class="hidden sm:grid sm:grid-cols-12 gap-3 px-3 text-xs font-semibold text-slate-500">
                            <div class="col-span-5">Produk</div>
                            <div class="col-span-2">Qty</div>
                            <div class="col-span-2">Harga Satuan</div>
                            <div class="col-span-2 text-right">Subtotal</div>
                            <div class="col-span-1 text-center">Aksi</div>
                        </div>

                        @foreach ($items as $idx => $row)
                            @php
                                $rowSubtotal = max(0, (int) ($row['quantity'] ?? 0)) * max(0, (float) ($row['unit_cost'] ?? 0));
                            @endphp
                            <div wire:key="create-po-item-{{ $idx }}" class="grid grid-cols-12 gap-3 items-center bg-slate-50/80 p-3 rounded-xl border border-slate-200/70">
                                <div class="col-span-12 sm:col-span-5">
                                    <label class="sm:hidden block text-xs font-medium text-slate-500 mb-1">Produk</label>
                                    <select
                                        wire:model.live="items.{{ $idx }}.product_id"
                                        wire:change="onProductSelected({{ $idx }})"
                                        required
                                        class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                                    >
                                        <option value="">-- Pilih Produk --</option>
                                        @foreach ($products as $prod)
                                            <option value="{{ $prod->id }}">{{ $prod->name }} (Stok: {{ $prod->stock }})</option>
                                        @endforeach
                                    </select>
                                    @error("items.{$idx}.product_id") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="col-span-4 sm:col-span-2">
                                    <label class="sm:hidden block text-xs font-medium text-slate-500 mb-1">Qty</label>
                                    <input
                                        type="number"
                                        wire:model.live="items.{{ $idx }}.quantity"
                                        min="1"
                                        required
                                        placeholder="1"
                                        class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 tabular-nums focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                                    >
                                    @error("items.{$idx}.quantity") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="col-span-8 sm:col-span-2">
                                    <label class="sm:hidden block text-xs font-medium text-slate-500 mb-1">Harga Satuan</label>
                                    <input
                                        type="number"
                                        wire:model.live="items.{{ $idx }}.unit_cost"
                                        min="0"
                                        required
                                        placeholder="0"
                                        class="block w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 tabular-nums focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                                    >
                                    @error("items.{$idx}.unit_cost") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div class="col-span-9 sm:col-span-2 text-left sm:text-right text-sm font-semibold text-slate-800 tabular-nums">
                                    <span class="sm:hidden text-xs font-normal text-slate-500 mr-1">Subtotal:</span>
                                    Rp {{ number_format($rowSubtotal, 0, ',', '.') }}
                                </div>

                                <div class="col-span-3 sm:col-span-1 text-right sm:text-center">
                                    <x-button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        icon="x"
                                        wire:click="removeItemRow({{ $idx }})"
                                        class="px-2! text-slate-400 hover:text-rose-600"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            <!-- Right Column: Summary & Submit -->
            <div class="lg:col-span-1">
                <x-card title="Ringkasan Pembelian" class="lg:sticky lg:top-6">
                    <div class="space-y-4 tabular-nums">
                        <div class="space-y-2.5 text-sm pb-4 border-b border-slate-100">
                            <div class="flex items-center justify-between text-slate-600">
                                <span>Total Baris / Unit</span>
                                <span class="font-medium text-slate-900">{{ count($items) }} baris · {{ $totalQty }} unit</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-800">Total Tagihan</span>
                                <span class="text-lg font-bold text-slate-900">Rp {{ number_format($totalAmount, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        <div>
                            <label for="po_dp" class="block text-sm font-semibold text-slate-800 mb-2">
                                Uang Muka / Dibayar Sekarang (Rp)
                            </label>
                            <input
                                type="number"
                                id="po_dp"
                                wire:model.live="down_payment"
                                min="0"
                                placeholder="0"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('down_payment') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-sm">
                            <span class="text-slate-600">Sisa Hutang</span>
                            <span class="font-bold {{ $remainingDebt > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                Rp {{ number_format($remainingDebt, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="space-y-2.5 pt-2">
                            <x-button
                                type="submit"
                                variant="primary"
                                loading="savePurchase"
                                class="w-full"
                            >
                                Simpan Purchase Order
                            </x-button>
                            <x-button
                                href="{{ route('purchases.index') }}"
                                variant="secondary"
                                class="w-full"
                            >
                                Batal
                            </x-button>
                        </div>
                    </div>
                </x-card>
            </div>
        </div>
    </form>
</div>
