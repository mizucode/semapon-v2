<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight truncate">{{ $pageTitle }}</h1>
        </div>
        @if ($mode === 'income' || $mode === 'expenses')
            <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                @if ($mode === 'income')
                    <x-button
                        type="button"
                        variant="primary"
                        icon="plus"
                        wire:click="openCashInModal"
                    >
                        Tambah Kas Masuk
                    </x-button>
                @endif
                @if ($mode === 'expenses')
                    <x-button
                        type="button"
                        variant="danger"
                        icon="plus"
                        wire:click="openExpenseModal"
                    >
                        Tambah Pengeluaran
                    </x-button>
                @endif
            </div>
        @endif
    </div>

    <!-- Floating Action Button (Mobile) -->
    @if ($mode === 'income')
        <button
            type="button"
            wire:click="openCashInModal"
            class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full shadow-lg shadow-primary-600/30 active:scale-95 transition-all cursor-pointer"
            aria-label="Tambah Kas Masuk"
            title="Tambah Kas Masuk"
        >
            <i data-lucide="plus" class="w-6 h-6"></i>
        </button>
    @elseif ($mode === 'expenses')
        <button
            type="button"
            wire:click="openExpenseModal"
            class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-rose-600 hover:bg-rose-700 text-white rounded-full shadow-lg shadow-rose-600/30 active:scale-95 transition-all cursor-pointer"
            aria-label="Tambah Pengeluaran"
            title="Tambah Pengeluaran"
        >
            <i data-lucide="plus" class="w-6 h-6"></i>
        </button>
    @endif

    <!-- Financial KPI Cards -->
    @if ($mode === 'summary' && $summary)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 tabular-nums">
            <x-stat-card
                label="Pemasukan Kas"
                :value="'Rp ' . number_format($summary['total_income'], 0, ',', '.')"
                valueClass="text-emerald-600"
                description="Total penerimaan uang"
            />
            <x-stat-card
                label="Pengeluaran Kas"
                :value="'Rp ' . number_format($summary['total_expense'], 0, ',', '.')"
                valueClass="text-rose-600"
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
    @endif

    <!-- Filter & Date Range Bar -->
    <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
            @if ($mode === 'summary')
                <select
                    wire:model.live="typeFilter"
                    class="w-full lg:w-64 rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-700 font-medium focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all cursor-pointer"
                >
                    <option value="">Semua Transaksi (Masuk & Keluar)</option>
                    <option value="in">Kas Masuk Saja (+)</option>
                    <option value="out">Kas Keluar Saja (-)</option>
                </select>
            @else
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <x-badge :variant="$mode === 'income' ? 'success' : 'danger'" size="sm" class="rounded-lg!">
                        {{ $mode === 'income' ? 'Khusus Kas Masuk (+)' : 'Khusus Kas Keluar (-)' }}
                    </x-badge>
                </div>
            @endif

            <!-- Shared Date Range -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-2">
                <span class="text-xs font-medium text-slate-500 shrink-0">Periode:</span>
                <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-1.5 sm:gap-2">
                    <input
                        type="date"
                        wire:model.live="startDate"
                        class="w-full sm:w-auto rounded-lg border border-slate-200 bg-white px-2.5 sm:px-3.5 py-2.5 text-xs text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                    >
                    <span class="text-xs text-slate-400 shrink-0">s/d</span>
                    <input
                        type="date"
                        wire:model.live="endDate"
                        class="w-full sm:w-auto rounded-lg border border-slate-200 bg-white px-2.5 sm:px-3.5 py-2.5 text-xs text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                    >
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Dual Chart (Ringkasan Kas: Masuk vs Keluar) -->
    @if ($summaryChart && $mode === 'summary')
        @php
            $formatCompactSummary = static function (float $val): string {
                if ($val >= 1_000_000) {
                    return 'Rp ' . rtrim(rtrim(number_format($val / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
                }
                if ($val >= 1_000) {
                    return 'Rp ' . number_format($val / 1_000, 0, ',', '.') . ' rb';
                }
                return 'Rp ' . number_format($val, 0, ',', '.');
            };
        @endphp
        <div
            x-data="{ active: null }"
            class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 tabular-nums"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Grafik Arus Kas Harian</h2>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 mt-1">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span>
                            Masuk: <span class="font-semibold text-emerald-600">Rp {{ number_format($summaryChart['total_income'], 0, ',', '.') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2.5 h-2.5 rounded-xs bg-rose-500"></span>
                            Keluar: <span class="font-semibold text-rose-600">Rp {{ number_format($summaryChart['total_expense'], 0, ',', '.') }}</span>
                        </span>
                    </div>
                </div>

                <div class="min-h-6 flex items-center">
                    <template x-if="active">
                        <div class="inline-flex flex-wrap items-center gap-2 px-3 py-1 rounded-lg text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200/80">
                            <span x-text="active.full_date" class="font-semibold text-slate-900"></span>
                            <span>·</span>
                            <span class="text-emerald-600 font-semibold" x-text="'+Rp ' + Number(active.income).toLocaleString('id-ID')"></span>
                            <span>/</span>
                            <span class="text-rose-600 font-semibold" x-text="'-Rp ' + Number(active.expense).toLocaleString('id-ID')"></span>
                        </div>
                    </template>
                    <template x-if="!active">
                        <span class="text-[11px] text-slate-400">Arahkan kursor / tap batang untuk detail</span>
                    </template>
                </div>
            </div>

            @if ($summaryChart['max'] <= 0)
                <div class="h-44 rounded-xl bg-slate-50/80 border border-dashed border-slate-200 flex flex-col items-center justify-center text-center px-4">
                    <i data-lucide="bar-chart-3" class="w-7 h-7 text-slate-300 mb-2"></i>
                    <p class="text-xs font-medium text-slate-500">Belum ada data arus kas pada periode ini.</p>
                </div>
            @else
                <div class="flex items-stretch gap-3">
                    <!-- Y-Axis Labels -->
                    <div class="hidden sm:flex flex-col justify-between text-[10px] text-slate-400 font-medium text-right w-16 pb-6 shrink-0">
                        <span>{{ $formatCompactSummary($summaryChart['max']) }}</span>
                        <span>{{ $formatCompactSummary($summaryChart['max'] / 2) }}</span>
                        <span>Rp 0</span>
                    </div>

                    <!-- Dual Bars Area -->
                    <div class="flex-1 overflow-x-auto no-scrollbar">
                        <div class="relative min-w-full" style="min-width: {{ max(count($summaryChart['points']) * 34, 340) }}px;">
                            <!-- Gridlines -->
                            <div class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between">
                                <div class="border-t border-dashed border-slate-100"></div>
                                <div class="border-t border-dashed border-slate-100"></div>
                                <div class="border-t border-slate-200/80"></div>
                            </div>

                            <!-- Paired Bars -->
                            <div class="relative z-10 flex items-end justify-between gap-2 h-44 pt-2">
                                @foreach ($summaryChart['points'] as $pt)
                                    <div
                                        wire:key="summary-chart-bar-{{ $pt['date'] }}"
                                        @mouseenter="active = @js($pt)"
                                        @mouseleave="active = null"
                                        @click="active = @js($pt)"
                                        class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer"
                                    >
                                        <div class="w-full max-w-10 flex-1 flex items-end justify-center gap-0.5">
                                            <div
                                                class="w-1/2 rounded-t-xs transition-all duration-200 {{ $pt['income'] > 0 ? 'bg-emerald-500 group-hover:bg-emerald-600' : 'bg-slate-200/60' }}"
                                                style="height: {{ $pt['income'] > 0 ? max($pt['income_percent'], 4) : 2 }}%;"
                                            ></div>
                                            <div
                                                class="w-1/2 rounded-t-xs transition-all duration-200 {{ $pt['expense'] > 0 ? 'bg-rose-500 group-hover:bg-rose-600' : 'bg-slate-200/60' }}"
                                                style="height: {{ $pt['expense'] > 0 ? max($pt['expense_percent'], 4) : 2 }}%;"
                                            ></div>
                                        </div>
                                        <span class="mt-1.5 text-[10px] text-slate-400 group-hover:text-slate-700 font-medium whitespace-nowrap">
                                            {{ $pt['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Daily Trend Chart (Pemasukan & Pengeluaran) -->
    @if ($chart && ($mode === 'income' || $mode === 'expenses'))
        @php
            $isIncome = $mode === 'income';
            $formatCompact = static function (float $val): string {
                if ($val >= 1_000_000) {
                    return 'Rp ' . rtrim(rtrim(number_format($val / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
                }
                if ($val >= 1_000) {
                    return 'Rp ' . number_format($val / 1_000, 0, ',', '.') . ' rb';
                }
                return 'Rp ' . number_format($val, 0, ',', '.');
            };
        @endphp
        <div
            x-data="{ active: null }"
            class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-2xs space-y-4 tabular-nums"
        >
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        {{ $isIncome ? 'Grafik Tren Pemasukan Harian' : 'Grafik Tren Pengeluaran Harian' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Total periode: <span class="font-semibold {{ $isIncome ? 'text-emerald-600' : 'text-rose-600' }}">Rp {{ number_format($chart['total'], 0, ',', '.') }}</span>
                        · Rata-rata: <span class="font-medium text-slate-700">Rp {{ number_format($chart['average'], 0, ',', '.') }}/hari</span>
                    </p>
                </div>

                <div class="min-h-6 flex items-center">
                    <template x-if="active">
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg text-xs font-medium {{ $isIncome ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/70' : 'bg-rose-50 text-rose-700 border border-rose-200/70' }}">
                            <span x-text="active.full_date" class="font-semibold"></span>
                            <span>·</span>
                            <span x-text="'Rp ' + Number(active.amount).toLocaleString('id-ID')" class="font-bold"></span>
                            <span class="text-[11px] opacity-80" x-text="'(' + active.count + ' tx)'"></span>
                        </div>
                    </template>
                    <template x-if="!active">
                        <span class="text-[11px] text-slate-400">Arahkan kursor / tap batang untuk detail</span>
                    </template>
                </div>
            </div>

            @if ($chart['total'] <= 0)
                <div class="h-44 rounded-xl bg-slate-50/80 border border-dashed border-slate-200 flex flex-col items-center justify-center text-center px-4">
                    <i data-lucide="bar-chart-3" class="w-7 h-7 text-slate-300 mb-2"></i>
                    <p class="text-xs font-medium text-slate-500">
                        Belum ada data {{ $isIncome ? 'pemasukan' : 'pengeluaran' }} pada periode ini.
                    </p>
                </div>
            @else
                <div class="flex items-stretch gap-3">
                    <!-- Y-Axis Labels -->
                    <div class="hidden sm:flex flex-col justify-between text-[10px] text-slate-400 font-medium text-right w-16 pb-6 shrink-0">
                        <span>{{ $formatCompact($chart['max']) }}</span>
                        <span>{{ $formatCompact($chart['max'] / 2) }}</span>
                        <span>Rp 0</span>
                    </div>

                    <!-- Bars Area -->
                    <div class="flex-1 overflow-x-auto no-scrollbar">
                        <div class="relative min-w-full" style="min-width: {{ max(count($chart['points']) * 28, 320) }}px;">
                            <!-- Gridlines -->
                            <div class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between">
                                <div class="border-t border-dashed border-slate-100"></div>
                                <div class="border-t border-dashed border-slate-100"></div>
                                <div class="border-t border-slate-200/80"></div>
                            </div>

                            <!-- Bars -->
                            <div class="relative z-10 flex items-end justify-between gap-1.5 h-44 pt-2">
                                @foreach ($chart['points'] as $idx => $pt)
                                    <div
                                        wire:key="chart-bar-{{ $mode }}-{{ $pt['date'] }}"
                                        @mouseenter="active = @js($pt)"
                                        @mouseleave="active = null"
                                        @click="active = @js($pt)"
                                        class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer"
                                    >
                                        <div class="w-full max-w-8 flex-1 flex items-end justify-center">
                                            <div
                                                class="w-full rounded-t-md transition-all duration-200 {{ $pt['amount'] > 0 ? ($isIncome ? 'bg-emerald-500 group-hover:bg-emerald-600' : 'bg-rose-500 group-hover:bg-rose-600') : 'bg-slate-200/60' }}"
                                                style="height: {{ $pt['amount'] > 0 ? max($pt['percent'], 4) : 2 }}%;"
                                            ></div>
                                        </div>
                                        <span class="mt-1.5 text-[10px] text-slate-400 group-hover:text-slate-700 font-medium whitespace-nowrap">
                                            {{ $pt['label'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- BUKU KAS -->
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
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-4 sm:space-y-5">
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Catat Pengeluaran Toko</h2>
                        <button
                            type="button"
                            wire:click="$set('showExpenseModal', false)"
                            aria-label="Tutup modal"
                            class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        >
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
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

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showExpenseModal', false)" class="w-full sm:w-auto">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="danger" loading="submitExpense" class="w-full sm:w-auto">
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
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-4 sm:space-y-5">
                    <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">Tambah Saldo Kas Masuk</h2>
                        <button
                            type="button"
                            wire:click="$set('showCashInModal', false)"
                            aria-label="Tutup modal"
                            class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        >
                            <i data-lucide="x" class="w-5 h-5"></i>
                        </button>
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

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showCashInModal', false)" class="w-full sm:w-auto">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="submitCashIn" class="w-full sm:w-auto">
                                Simpan Kas Masuk
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
