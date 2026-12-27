<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Keuangan & Laporan</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                type="button"
                variant="outline"
                icon="download"
                wire:click="exportExcel"
                loading="exportExcel"
            >
                Export Excel
            </x-button>
            <x-button
                type="button"
                variant="outline"
                icon="arrow-down-left"
                wire:click="openCashInModal"
            >
                Tambah Kas Masuk
            </x-button>
            <x-button
                type="button"
                variant="danger"
                icon="arrow-up-right"
                wire:click="openExpenseModal"
            >
                Catat Pengeluaran
            </x-button>
        </div>
    </div>

    <!-- Financial KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 tabular-nums">
        <x-stat-card
            label="Pemasukan Kas"
            :value="'Rp ' . number_format($summary['total_income'], 0, ',', '.')"
            description="Total penerimaan uang"
        />
        <x-stat-card
            label="Pengeluaran Kas"
            :value="'Rp ' . number_format($summary['total_expense'], 0, ',', '.')"
            description="Biaya & operasional"
        />
        <x-stat-card
            label="Saldo Kas Riil"
            :value="'Rp ' . number_format($summary['net_profit'], 0, ',', '.')"
            description="Selisih arus kas"
        />
        <x-stat-card
            label="Piutang Pelanggan"
            :value="'Rp ' . number_format($summary['total_receivables'], 0, ',', '.')"
            description="Tagihan servis belum lunas"
        />
    </div>

    <!-- Unified Tabs & Date Range Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs space-y-3">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            <!-- Tabs -->
            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar">
                <button
                    type="button"
                    wire:click="$set('activeTab', 'ledger')"
                    class="px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap cursor-pointer {{ $activeTab === 'ledger' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Buku Kas
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'overview')"
                    class="px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap cursor-pointer {{ $activeTab === 'overview' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Ringkasan Servis
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'technicians')"
                    class="px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap cursor-pointer {{ $activeTab === 'technicians' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Kinerja Teknisi
                </button>
                <button
                    type="button"
                    wire:click="$set('activeTab', 'inventory')"
                    class="px-4 py-2.5 rounded-lg text-xs font-semibold transition-colors whitespace-nowrap cursor-pointer {{ $activeTab === 'inventory' ? 'bg-primary-600 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Valuasi Inventaris
                </button>
            </div>

            <!-- Shared Date Range -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                <span class="text-xs font-medium text-slate-500 shrink-0">Periode:</span>
                <input
                    type="date"
                    wire:model.live="startDate"
                    class="flex-1 sm:flex-initial rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
                <span class="text-xs text-slate-400 shrink-0">s/d</span>
                <input
                    type="date"
                    wire:model.live="endDate"
                    class="flex-1 sm:flex-initial rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
            </div>
        </div>

        @if ($activeTab === 'ledger')
            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                <select
                    wire:model.live="typeFilter"
                    class="w-full sm:w-64 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Transaksi (Masuk & Keluar)</option>
                    <option value="in">Kas Masuk Saja (+)</option>
                    <option value="out">Kas Keluar Saja (-)</option>
                </select>
            </div>
        @endif
    </div>

    <!-- TAB 1: BUKU KAS -->
    @if ($activeTab === 'ledger')
        @if ($transactions->isEmpty())
            <x-empty-state
                icon="wallet"
                title="Belum ada mutasi kas"
                description="Belum ada catatan pemasukan atau pengeluaran pada periode yang dipilih."
            />
        @else
            <!-- Desktop Table -->
            <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                            <tr>
                                <th class="py-3 px-5">Tanggal & Waktu</th>
                                <th class="py-3 px-5">Tipe Kas</th>
                                <th class="py-3 px-5">Kategori</th>
                                <th class="py-3 px-5">Keterangan / Rincian</th>
                                <th class="py-3 px-5">Petugas</th>
                                <th class="py-3 px-5 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach ($transactions as $tx)
                                <tr wire:key="cash-tx-row-{{ $tx->id }}" class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-5 whitespace-nowrap font-normal text-slate-500">
                                        {{ $tx->created_at->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <x-badge :variant="$tx->type === 'in' ? 'success' : 'danger'" size="sm">
                                            {{ $tx->type === 'in' ? 'Masuk' : 'Keluar' }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-slate-800 capitalize">
                                        {{ str_replace('_', ' ', $tx->category) }}
                                    </td>
                                    <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                        @if ($tx->description)
                                            <x-tooltip :text="$tx->description" class="max-w-sm">
                                                <span class="truncate block cursor-help">{{ $tx->description }}</span>
                                            </x-tooltip>
                                        @else
                                            <span>-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap font-normal text-slate-500">
                                        {{ $tx->user?->name ?? 'Sistem' }}
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-right font-semibold {{ $tx->type === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $tx->type === 'in' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Mobile Cards List -->
            <div class="sm:hidden space-y-3">
                @foreach ($transactions as $tx)
                    <x-card wire:key="cash-tx-card-{{ $tx->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <span class="text-sm font-semibold text-slate-900 capitalize block truncate">
                                    {{ str_replace('_', ' ', $tx->category) }}
                                </span>
                                <span class="text-xs text-slate-400 tabular-nums block mt-0.5">
                                    {{ $tx->created_at->format('d/m/Y H:i') }} · {{ $tx->user?->name ?? 'Sistem' }}
                                </span>
                            </div>
                            <x-badge :variant="$tx->type === 'in' ? 'success' : 'danger'" size="sm" class="shrink-0">
                                {{ $tx->type === 'in' ? 'Masuk' : 'Keluar' }}
                            </x-badge>
                        </div>

                        @if ($tx->description)
                            <p class="text-xs text-slate-500 mt-2 leading-relaxed">{{ $tx->description }}</p>
                        @endif

                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs tabular-nums">
                            <span class="text-slate-500">Nominal</span>
                            <span class="text-sm font-bold {{ $tx->type === 'in' ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ $tx->type === 'in' ? '+' : '-' }} Rp {{ number_format($tx->amount, 0, ',', '.') }}
                            </span>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if ($transactions->hasPages())
                <div class="mt-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    @endif

    <!-- TAB 2: RINGKASAN SERVIS -->
    @if ($activeTab === 'overview' && $serviceStats)
        <div class="space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 tabular-nums">
                <x-stat-card label="Total Order Masuk" :value="number_format($serviceStats['total_orders'])" description="Periode terpilih" />
                <x-stat-card label="Servis Selesai" :value="number_format($serviceStats['completed_orders'])" description="Unit diambil pelanggan" />
                <x-stat-card label="Dalam Proses" :value="number_format($serviceStats['in_progress_orders'])" description="Antrean & pengerjaan aktif" />
                <x-stat-card label="Gagal / Dibatalkan" :value="number_format($serviceStats['cancelled_orders'])" description="Batal / tidak bisa perbaiki" />
            </div>

            <x-card title="Layanan & Jasa Paling Sering Dilakukan">
                <div class="space-y-2.5">
                    @forelse ($serviceStats['popular_services'] as $ps)
                        <div class="flex items-center justify-between text-xs p-3.5 rounded-xl bg-slate-50 border border-slate-100 tabular-nums">
                            <div>
                                <span class="font-semibold text-slate-900 text-sm block">{{ $ps->name }}</span>
                                <span class="text-xs text-slate-500">{{ $ps->count }} kali dikerjakan</span>
                            </div>
                            <span class="font-semibold text-slate-900 text-sm">Rp {{ number_format($ps->total_amount, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Belum ada data pengerjaan pada periode ini.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    @endif

    <!-- TAB 3: KINERJA TEKNISI -->
    @if ($activeTab === 'technicians')
        <x-card title="Produktivitas & Rekap Komisi Teknisi">
            @if (empty($techStats))
                <x-empty-state
                    icon="users"
                    title="Belum ada data teknisi"
                    description="Tambahkan teknisi di menu Teknisi & Komisi untuk melihat rekap produktivitas."
                />
            @else
                <div class="-mx-5 -my-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                            <tr>
                                <th class="py-3 px-5">Nama Teknisi</th>
                                <th class="py-3 px-5 text-center">Ditugaskan</th>
                                <th class="py-3 px-5 text-center">Selesai</th>
                                <th class="py-3 px-5 text-right">Omset Perbaikan</th>
                                <th class="py-3 px-5 text-right">Estimasi Komisi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach ($techStats as $ts)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-5 font-semibold text-slate-900">{{ $ts['name'] }}</td>
                                    <td class="py-3.5 px-5 text-center font-normal text-slate-600">{{ $ts['total_assigned'] }}</td>
                                    <td class="py-3.5 px-5 text-center font-semibold text-emerald-600">{{ $ts['completed'] }}</td>
                                    <td class="py-3.5 px-5 text-right font-semibold text-slate-900">
                                        Rp {{ number_format($ts['total_revenue'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3.5 px-5 text-right font-semibold text-primary-700">
                                        @if (($ts['commission_type'] ?? '') === 'salary')
                                            <span class="text-slate-500 font-normal">Karyawan (Gaji)</span>
                                        @else
                                            Rp {{ number_format($ts['commission_earned'], 0, ',', '.') }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    @endif

    <!-- TAB 4: VALUASI INVENTARIS -->
    @if ($activeTab === 'inventory' && $inventoryStats)
        <div class="space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5 tabular-nums">
                <x-stat-card label="Nilai Aset Stok (Modal)" :value="'Rp ' . number_format($inventoryStats['total_valuation'], 0, ',', '.')" description="Valuasi harga beli barang" />
                <x-stat-card label="Total Macam Item" :value="number_format($inventoryStats['total_items']) . ' SKU'" description="Varian produk terdaftar" />
                <x-stat-card label="Total Kuantitas Fisik" :value="number_format($inventoryStats['total_units']) . ' Unit'" description="Seluruh unit di gudang" />
                <x-stat-card label="Stok Menipis" :value="number_format($inventoryStats['low_stock_count']) . ' Item'" description="Di bawah batas minimum" />
            </div>

            <x-card title="Suku Cadang Paling Cepat Berputar (Fast Moving)">
                <div class="space-y-2.5">
                    @forelse ($inventoryStats['top_parts'] as $tp)
                        <div class="flex items-center justify-between text-xs p-3.5 rounded-xl bg-slate-50 border border-slate-100 tabular-nums">
                            <div>
                                <span class="font-semibold text-slate-900 text-sm block">{{ $tp->product?->name ?? 'Item Sparepart' }}</span>
                                <span class="text-xs text-slate-500">{{ $tp->total_qty }} unit terpakai dalam servis</span>
                            </div>
                            <span class="font-semibold text-slate-900 text-sm">Rp {{ number_format($tp->total_revenue, 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-6">Belum ada sparepart yang terpasang pada order.</p>
                    @endforelse
                </div>
            </x-card>
        </div>
    @endif

    <!-- Modal: Record Expense -->
    @if ($showExpenseModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showExpenseModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showExpenseModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Catat Pengeluaran Toko</h2>
                    </div>

                    <form wire:submit="submitExpense" class="space-y-4">
                        <div>
                            <label for="exp_amount" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nominal Biaya (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                id="exp_amount"
                                wire:model="expense_amount"
                                min="1"
                                required
                                placeholder="0"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('expense_amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="exp_cat" class="block text-sm font-semibold text-slate-800 mb-2">Kategori Biaya</label>
                                <select
                                    id="exp_cat"
                                    wire:model="expense_category_id"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="">-- Biaya Umum --</option>
                                    @foreach ($expenseCategories as $ec)
                                        <option value="{{ $ec->id }}">{{ $ec->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="exp_method" class="block text-sm font-semibold text-slate-800 mb-2">Metode Bayar</label>
                                <select
                                    id="exp_method"
                                    wire:model="expense_method"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                    <option value="cash">Kas Tunai</option>
                                    <option value="transfer">Transfer Bank</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="exp_notes" class="block text-sm font-semibold text-slate-800 mb-2">
                                Keterangan Biaya <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                id="exp_notes"
                                wire:model="expense_notes"
                                rows="2"
                                required
                                placeholder="Contoh: Pembayaran listrik bulanan, beli sparepart, timah solder..."
                                class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            ></textarea>
                            @error('expense_notes') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showExpenseModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="danger" loading="submitExpense">
                                Simpan Biaya
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal: Manual Cash-In -->
    @if ($showCashInModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showCashInModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showCashInModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">Tambah Saldo Kas Masuk</h2>
                    </div>

                    <form wire:submit="submitCashIn" class="space-y-4">
                        <div>
                            <label for="ci_amount" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nominal Kas Masuk (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="number"
                                id="ci_amount"
                                wire:model="cash_in_amount"
                                min="1"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-emerald-700 font-semibold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('cash_in_amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="ci_cat" class="block text-sm font-semibold text-slate-800 mb-2">Sumber Kas</label>
                            <select
                                id="ci_cat"
                                wire:model="cash_in_category"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                                <option value="modal_awal">Modal Awal / Tambahan Kas Toko</option>
                                <option value="pendapatan_lain">Pendapatan Lain-lain</option>
                            </select>
                        </div>

                        <div>
                            <label for="ci_desc" class="block text-sm font-semibold text-slate-800 mb-2">
                                Keterangan <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="ci_desc"
                                wire:model="cash_in_desc"
                                required
                                placeholder="Contoh: Setoran uang kembalian kasir pagi..."
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('cash_in_desc') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showCashInModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="submitCashIn">
                                Simpan Kas Masuk
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
