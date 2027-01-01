<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
    @php
        $shop = app(\App\Services\TenantContext::class)->getStore();
        $limits = \App\Services\PlanAccess::forStore($shop);
        $exportsUsed = \App\Services\PlanAccess::exportsUsed($shop);
        $canExportExcel = \App\Services\PlanAccess::canExportExcel($limits, $exportsUsed, false);
    @endphp
    <x-report-plan-usage :limits="$limits" :exports-used="$exportsUsed" />
    <!-- Header -->
    <div class="flex items-center gap-2.5">
        <a
            href="{{ route('menu') }}"
            wire:navigate
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
            aria-label="Kembali ke Menu"
        >
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">{{ $pageTitle }}</h1>
    </div>

    <!-- Action & Date Range Bar -->
    <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5">
                @unless (app(\App\Services\TenantContext::class)->isTechnician())
                <x-button
                    type="button"
                    variant="success"
                    :icon="$canExportExcel ? 'download' : 'lock'"
                    wire:click="exportExcel"
                    loading="exportExcel"
                    class="w-full sm:w-auto"
                >
                    Export Excel
                </x-button>
                @endunless
                @unless (app(\App\Services\TenantContext::class)->isTechnician())
                <x-button
                    type="button"
                    variant="primary"
                    :icon="$limits['csv'] ? 'file-spreadsheet' : 'lock'"
                    wire:click="exportOrders"
                    loading="exportOrders"
                    class="w-full sm:w-auto"
                >
                    Export CSV
                </x-button>
                @endunless
            </div>

            @if ($activeTab !== 'inventory')
                <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2">
                    <div class="flex items-center gap-2">
                        <span wire:loading wire:target="startDate,endDate,technicianStatus,orderStatus" class="text-primary-600 shrink-0">
                            <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                        </span>
                        @if ($activeTab === 'overview')
                            <x-custom-select
                                wire:model.live="orderStatus"
                                :options="[
                                    '' => 'Semua Status',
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
                                ]"
                                placeholder="Semua Status"
                                header="Filter Status Servis"
                                class="w-full sm:w-52"
                            />
                        @endif
                        @if ($activeTab === 'technicians')
                            <x-custom-select
                                wire:model.live="technicianStatus"
                                :options="[
                                    'all' => 'Semua Karyawan',
                                    'active' => 'Karyawan Aktif',
                                    'inactive' => 'Tidak Aktif',
                                ]"
                                placeholder="Semua Karyawan"
                                header="Filter Status Karyawan"
                                class="w-full sm:w-48"
                            />
                        @endif
                    </div>
                    <div class="grid grid-cols-[1fr_auto_1fr] sm:flex items-center gap-1.5 sm:gap-2">
                        <span class="hidden sm:inline text-xs font-medium text-slate-500 shrink-0">Periode:</span>
                        <input
                            type="date"
                            wire:model.live="startDate"
                            class="w-full sm:w-auto rounded-lg border border-slate-200 bg-white px-2.5 sm:px-3.5 py-3 text-sm text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        <span class="text-xs text-slate-400 shrink-0">s/d</span>
                        <input
                            type="date"
                            wire:model.live="endDate"
                            class="w-full sm:w-auto rounded-lg border border-slate-200 bg-white px-2.5 sm:px-3.5 py-3 text-sm text-slate-700 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Tab 1: OVERVIEW SERVIS -->
    @if ($activeTab === 'overview' && $serviceStats)
        <div class="space-y-4 sm:space-y-6">
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-5 tabular-nums">
                <x-stat-card
                    label="Omset Servis"
                    :value="'Rp ' . number_format($serviceStats['total_revenue'], 0, ',', '.')"
                    valueClass="text-emerald-600"
                    description="Servis selesai / diambil"
                    class="col-span-2 md:col-span-1"
                />
                <x-stat-card
                    label="Total Order Masuk"
                    :value="number_format($serviceStats['total_orders'])"
                    description="Periode terpilih"
                />
                <x-stat-card
                    label="Servis Selesai"
                    :value="number_format($serviceStats['completed_orders'])"
                    description="Unit diambil pelanggan"
                />
                <x-stat-card
                    label="Dalam Proses"
                    :value="number_format($serviceStats['in_progress_orders'])"
                    description="Antrean & pengerjaan aktif"
                />
                <x-stat-card
                    label="Gagal / Dibatalkan"
                    :value="number_format($serviceStats['cancelled_orders'])"
                    description="Batal / tidak bisa perbaiki"
                />
            </div>

            <!-- Grafik Tren Omset & Order Harian -->
            @if ($serviceTrend)
                @php
                    $useRevenueScale = $serviceTrend['max_revenue'] > 0;
                    $formatCompactService = static function (float $val): string {
                        if ($val >= 1_000_000) {
                            return 'Rp ' . rtrim(rtrim(number_format($val / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
                        }
                        if ($val >= 1_000) {
                            return 'Rp ' . number_format($val / 1_000, 0, ',', '.') . ' rb';
                        }
                        return 'Rp ' . number_format($val, 0, ',', '.');
                    };
                @endphp
                <x-card title="Grafik Tren Omset & Order Harian" x-data="{ active: null }" class="tabular-nums">
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <p class="text-xs text-slate-500">
                                Total omset: <span class="font-semibold text-emerald-600">Rp {{ number_format($serviceTrend['total_revenue'], 0, ',', '.') }}</span>
                                · Total order: <span class="font-medium text-slate-700">{{ number_format($serviceTrend['total_orders']) }} unit</span>
                            </p>

                            <div class="min-h-6 flex items-center">
                                <template x-if="active">
                                    <div class="inline-flex flex-wrap items-center gap-2 px-3 py-1 rounded-lg text-xs font-medium bg-primary-50 text-primary-700 border border-primary-200/70">
                                        <span x-text="active.full_date" class="font-semibold"></span>
                                        <span>·</span>
                                        <span x-text="'Rp ' + Number(active.revenue).toLocaleString('id-ID')" class="font-bold"></span>
                                        <span class="text-[11px] opacity-80" x-text="'(' + active.orders + ' order)'"></span>
                                    </div>
                                </template>
                                <template x-if="!active">
                                    <span class="text-[11px] text-slate-400">Arahkan kursor / tap batang untuk detail</span>
                                </template>
                            </div>
                        </div>

                        @if ($serviceTrend['total_orders'] <= 0)
                            <x-empty-state
                                icon="bar-chart-3"
                                title="Belum ada data order servis"
                                description="Belum ada data order servis pada periode ini."
                            />
                        @else
                            <div class="flex items-stretch gap-3">
                                <div class="hidden sm:flex flex-col justify-between text-[10px] text-slate-400 font-medium text-right w-16 pb-6 shrink-0">
                                    @if ($useRevenueScale)
                                        <span>{{ $formatCompactService($serviceTrend['max_revenue']) }}</span>
                                        <span>{{ $formatCompactService($serviceTrend['max_revenue'] / 2) }}</span>
                                        <span>Rp 0</span>
                                    @else
                                        <span>{{ $serviceTrend['max_orders'] }} ord</span>
                                        <span>{{ (int) ceil($serviceTrend['max_orders'] / 2) }} ord</span>
                                        <span>0</span>
                                    @endif
                                </div>

                                <div class="flex-1 overflow-x-auto no-scrollbar">
                                    <div class="relative min-w-full" style="min-width: {{ max(count($serviceTrend['points']) * 28, 320) }}px;">
                                        <div class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between">
                                            <div class="border-t border-dashed border-slate-100"></div>
                                            <div class="border-t border-dashed border-slate-100"></div>
                                            <div class="border-t border-slate-200/80"></div>
                                        </div>

                                        <div class="relative z-10 flex items-end justify-between gap-1.5 h-44 pt-2">
                                            @foreach ($serviceTrend['points'] as $pt)
                                                @php $hasValue = $useRevenueScale ? $pt['revenue'] > 0 : $pt['orders'] > 0; @endphp
                                                <div
                                                    wire:key="service-chart-bar-{{ $pt['date'] }}"
                                                    @mouseenter="active = @js($pt)"
                                                    @mouseleave="active = null"
                                                    @click="active = @js($pt)"
                                                    class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer"
                                                >
                                                    <div class="w-full max-w-8 flex-1 flex items-end justify-center">
                                                        <div
                                                            class="w-full rounded-t-md transition-all duration-200 {{ $hasValue ? 'bg-primary-500 group-hover:bg-primary-600' : 'bg-slate-200/60' }}"
                                                            style="height: {{ $hasValue ? max($pt['percent'], 4) : 2 }}%;"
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
                </x-card>
            @endif

            <x-card title="Layanan & Jasa Paling Sering Dilakukan">
                @if ($serviceStats['popular_services']->isEmpty())
                    <x-empty-state
                        icon="sparkles"
                        title="Belum ada data pengerjaan"
                        description="Belum ada layanan yang dikerjakan pada periode ini."
                    />
                @else
                    <div class="space-y-2.5">
                        @foreach ($serviceStats['popular_services'] as $ps)
                            <div class="flex items-center justify-between gap-3 text-xs p-3.5 rounded-lg bg-slate-50 border border-slate-100 tabular-nums">
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-900 text-sm block truncate">{{ $ps->name }}</span>
                                    <span class="text-xs text-slate-500">{{ $ps->count }} kali dikerjakan</span>
                                </div>
                                <span class="font-semibold text-slate-900 text-sm whitespace-nowrap shrink-0">Rp {{ number_format($ps->total_amount, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    @endif

    <!-- Tab 2: KINERJA TEKNISI -->
    @if ($activeTab === 'technicians')
        @if (empty($techStats))
            <x-card title="Produktivitas & Rekap Komisi Teknisi">
                <x-empty-state
                    icon="users"
                    title="Belum ada data teknisi"
                    description="Tambahkan teknisi di menu Manajemen Teknisi untuk melihat rekap produktivitas."
                />
            </x-card>
        @else
            <!-- Desktop Table -->
            <div class="hidden sm:block">
                <x-card title="Produktivitas & Rekap Komisi Teknisi">
                    <div class="-mx-5 -my-5 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                                <tr>
                                    <th class="py-3 px-5">Nama Teknisi</th>
                                    <th class="py-3 px-5">Status</th>
                                    <th class="py-3 px-5">Spesialisasi</th>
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
                                        <td class="py-3.5 px-5">
                                            @if ($ts['is_active'] ?? true)
                                                <x-badge variant="success">Aktif</x-badge>
                                            @else
                                                <x-badge variant="secondary">Tidak Aktif</x-badge>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-5 capitalize font-normal text-slate-600">{{ $ts['specialization'] }}</td>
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
                </x-card>
            </div>

            <!-- Mobile Cards -->
            <div class="sm:hidden space-y-3">
                @foreach ($techStats as $ts)
                    <x-card>
                        <div class="space-y-3 tabular-nums">
                            <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-slate-100">
                                <div class="min-w-0">
                                    <h3 class="text-[15px] font-bold text-slate-900 truncate">{{ $ts['name'] }}</h3>
                                    <p class="text-xs text-slate-500 capitalize mt-0.5">{{ $ts['specialization'] }}</p>
                                </div>
                                @if ($ts['is_active'] ?? true)
                                    <x-badge variant="success" size="sm" class="shrink-0">Aktif</x-badge>
                                @else
                                    <x-badge variant="secondary" size="sm" class="shrink-0">Tidak Aktif</x-badge>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-100">
                                    <span class="text-slate-500 block">Ditugaskan</span>
                                    <span class="text-sm font-bold text-slate-900 mt-0.5 block">{{ $ts['total_assigned'] }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-emerald-50/60 border border-emerald-100">
                                    <span class="text-emerald-700 block">Selesai</span>
                                    <span class="text-sm font-bold text-emerald-700 mt-0.5 block">{{ $ts['completed'] }}</span>
                                </div>
                            </div>

                            <div class="space-y-1.5 text-xs pt-2.5 border-t border-slate-100">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Omset Perbaikan</span>
                                    <span class="font-bold text-slate-900">Rp {{ number_format($ts['total_revenue'], 0, ',', '.') }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Estimasi Komisi</span>
                                    <span class="font-bold text-primary-700">
                                        @if (($ts['commission_type'] ?? '') === 'salary')
                                            <span class="text-slate-500 font-medium">Karyawan (Gaji)</span>
                                        @else
                                            Rp {{ number_format($ts['commission_earned'], 0, ',', '.') }}
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    @endif

    <!-- Tab 3: VALUASI INVENTARIS -->
    @if ($activeTab === 'inventory')
        <div class="space-y-4 sm:space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 tabular-nums">
                <x-stat-card
                    label="Nilai Aset Stok (Modal)"
                    :value="'Rp ' . number_format($inventoryStats['total_valuation'], 0, ',', '.')"
                    description="Valuasi harga beli barang"
                    class="col-span-2 lg:col-span-1"
                />
                <x-stat-card
                    label="Total Macam Item"
                    :value="number_format($inventoryStats['total_items']) . ' SKU'"
                    description="Varian produk terdaftar"
                />
                <x-stat-card
                    label="Total Kuantitas Fisik"
                    :value="number_format($inventoryStats['total_units']) . ' Unit'"
                    description="Seluruh unit di gudang"
                />
                <x-stat-card
                    label="Stok Menipis"
                    :value="number_format($inventoryStats['low_stock_count']) . ' Item'"
                    :valueClass="$inventoryStats['low_stock_count'] > 0 ? 'text-amber-600' : 'text-slate-900'"
                    description="Di bawah batas minimum"
                />
            </div>

            <x-card title="Suku Cadang Paling Cepat Berputar (Fast Moving)">
                @if ($inventoryStats['top_parts']->isEmpty())
                    <x-empty-state
                        icon="cpu"
                        title="Belum ada pemakaian sparepart"
                        description="Belum ada sparepart yang terpasang pada order servis."
                    />
                @else
                    <div class="space-y-2.5">
                        @foreach ($inventoryStats['top_parts'] as $tp)
                            <div class="flex items-center justify-between gap-3 text-xs p-3.5 rounded-lg bg-slate-50 border border-slate-100 tabular-nums">
                                <div class="min-w-0">
                                    <span class="font-semibold text-slate-900 text-sm block truncate">{{ $tp->product?->name ?? 'Item Sparepart' }}</span>
                                    <span class="text-xs text-slate-500">{{ $tp->total_qty }} unit terpakai dalam servis</span>
                                </div>
                                <span class="font-semibold text-slate-900 text-sm whitespace-nowrap shrink-0">Rp {{ number_format($tp->total_revenue, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    @endif

    <!-- Tab 4: KEUANGAN & ARUS KAS -->
    @if ($activeTab === 'financial' && $financialSummary)
        <div class="space-y-4 sm:space-y-6">
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5 tabular-nums">
                <x-stat-card
                    label="Pemasukan Kas"
                    :value="'Rp ' . number_format($financialSummary['total_income'], 0, ',', '.')"
                    valueClass="text-emerald-600"
                    description="Total penerimaan uang"
                    class="col-span-2 lg:col-span-1"
                />
                <x-stat-card
                    label="Pengeluaran Toko"
                    :value="'Rp ' . number_format($financialSummary['total_expense'], 0, ',', '.')"
                    valueClass="text-rose-600"
                    description="Biaya & operasional"
                />
                <x-stat-card
                    label="Saldo Kas Bersih"
                    :value="'Rp ' . number_format($financialSummary['net_profit'], 0, ',', '.')"
                    :valueClass="$financialSummary['net_profit'] >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                    description="Selisih arus kas"
                />
                <x-stat-card
                    label="Piutang Pelanggan"
                    :value="'Rp ' . number_format($financialSummary['total_receivables'], 0, ',', '.')"
                    :valueClass="$financialSummary['total_receivables'] > 0 ? 'text-amber-600' : 'text-slate-900'"
                    description="Tagihan servis belum lunas"
                />
            </div>

            <!-- Grafik Arus Kas Harian -->
            @if ($cashFlowTrend)
                @php
                    $formatCompactCash = static function (float $val): string {
                        if ($val >= 1_000_000) {
                            return 'Rp ' . rtrim(rtrim(number_format($val / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt';
                        }
                        if ($val >= 1_000) {
                            return 'Rp ' . number_format($val / 1_000, 0, ',', '.') . ' rb';
                        }
                        return 'Rp ' . number_format($val, 0, ',', '.');
                    };
                @endphp
                <x-card title="Grafik Arus Kas Harian" x-data="{ active: null }" class="tabular-nums">
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-emerald-500"></span>
                                    Masuk: <span class="font-semibold text-emerald-600">Rp {{ number_format($cashFlowTrend['total_income'], 0, ',', '.') }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-xs bg-rose-500"></span>
                                    Keluar: <span class="font-semibold text-rose-600">Rp {{ number_format($cashFlowTrend['total_expense'], 0, ',', '.') }}</span>
                                </span>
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

                        @if ($cashFlowTrend['max'] <= 0)
                            <x-empty-state
                                icon="bar-chart-3"
                                title="Belum ada data arus kas"
                                description="Belum ada data arus kas pada periode ini."
                            />
                        @else
                            <div class="flex items-stretch gap-3">
                                <div class="hidden sm:flex flex-col justify-between text-[10px] text-slate-400 font-medium text-right w-16 pb-6 shrink-0">
                                    <span>{{ $formatCompactCash($cashFlowTrend['max']) }}</span>
                                    <span>{{ $formatCompactCash($cashFlowTrend['max'] / 2) }}</span>
                                    <span>Rp 0</span>
                                </div>

                                <div class="flex-1 overflow-x-auto no-scrollbar">
                                    <div class="relative min-w-full" style="min-width: {{ max(count($cashFlowTrend['points']) * 34, 340) }}px;">
                                        <div class="pointer-events-none absolute inset-x-0 top-0 bottom-6 flex flex-col justify-between">
                                            <div class="border-t border-dashed border-slate-100"></div>
                                            <div class="border-t border-dashed border-slate-100"></div>
                                            <div class="border-t border-slate-200/80"></div>
                                        </div>

                                        <div class="relative z-10 flex items-end justify-between gap-2 h-44 pt-2">
                                            @foreach ($cashFlowTrend['points'] as $pt)
                                                <div
                                                    wire:key="report-cash-bar-{{ $pt['date'] }}"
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
                </x-card>
            @endif

            <!-- Breakdown Pengeluaran per Kategori -->
            <x-card title="Breakdown Pengeluaran per Kategori">
                @if (empty($expenseBreakdown))
                    <x-empty-state
                        icon="wallet"
                        title="Belum ada pengeluaran"
                        description="Belum ada transaksi kas keluar pada periode ini."
                    />
                @else
                    <div class="space-y-3.5 tabular-nums">
                        @foreach ($expenseBreakdown as $item)
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="font-semibold text-slate-800 truncate">{{ $item['label'] }}</span>
                                        <span class="text-[11px] text-slate-400 shrink-0">{{ $item['count'] }} transaksi</span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="font-semibold text-rose-600">Rp {{ number_format($item['total'], 0, ',', '.') }}</span>
                                        <span class="text-[11px] font-medium text-slate-500 w-10 text-right">{{ $item['percent'] }}%</span>
                                    </div>
                                </div>
                                <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-rose-500 transition-all duration-300"
                                        style="width: {{ max($item['percent'], 2) }}%;"
                                    ></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    @endif
</div>
