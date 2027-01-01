<div class="space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Analisis Platform</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Metrik SaaS, pertumbuhan pelanggan berbayar, distribusi paket, dan tren 12 bulan (tidak termasuk toko internal).</p>
    </div>

    <!-- Primary SaaS Metrics -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="MRR Terverifikasi"
            :value="'Rp ' . number_format($analytics['mrr'], 0, ',', '.')"
            valueClass="text-emerald-600 text-lg! sm:text-2xl!"
            icon="trending-up"
            :description="$analytics['paid_stores_count'] . ' toko berbayar aktif'"
        />
        <x-stat-card
            label="ARR (MRR × 12)"
            :value="'Rp ' . number_format($analytics['arr'], 0, ',', '.')"
            valueClass="text-indigo-600 text-lg! sm:text-2xl!"
            icon="calendar-range"
            description="Proyeksi tahunan"
        />
        <x-stat-card
            label="ARPU per Toko"
            :value="$analytics['arpu'] !== null ? 'Rp ' . number_format($analytics['arpu'], 0, ',', '.') : '—'"
            icon="user-check"
            description="Rata-rata bulanan per toko"
        />
        <x-stat-card
            label="Pertumbuhan Pelanggan"
            :value="$analytics['growth_rate'] !== null ? ($analytics['growth_rate'] >= 0 ? '+' : '') . $analytics['growth_rate'] . '%' : '—'"
            icon="bar-chart-3"
            description="Dibanding awal bulan"
        />
    </div>

    <!-- Secondary Ratios -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="Konversi Trial (30 Hari)"
            :value="$analytics['trial_conversion_rate'] !== null ? $analytics['trial_conversion_rate'] . '%' : '—'"
            icon="sparkles"
            description="Kohort 30 hari terakhir"
        />
        <x-stat-card
            label="Tingkat Perpanjangan"
            :value="$analytics['renewal_rate'] !== null ? $analytics['renewal_rate'] . '%' : '—'"
            icon="refresh-cw"
            description="Jatuh tempo bulan ini"
        />
        <x-stat-card
            label="Churn Pelanggan"
            :value="$analytics['churn_rate'] !== null ? $analytics['churn_rate'] . '%' : '—'"
            valueClass="text-rose-600"
            icon="user-minus"
            description="Berhenti/kedaluwarsa bulan ini"
        />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Plan Distribution -->
        <x-card rounded="rounded-2xl">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Distribusi Paket Toko</h2>
            <div class="space-y-3 text-xs">
                @foreach ($analytics['plan_distribution'] as $dist)
                    <div class="space-y-1">
                        <div class="flex justify-between tabular-nums">
                            <span class="font-semibold text-slate-700">{{ $dist['name'] }}</span>
                            <span class="text-slate-500">{{ $dist['count'] }} toko ({{ $dist['percentage'] }}%)</span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full bg-primary-600 rounded-full" style="width: {{ min(100, $dist['percentage']) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-card>

        <!-- 12-Month Trend Table -->
        <x-card rounded="rounded-2xl" class="lg:col-span-2">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Tren 12 Bulan Terakhir</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-2xs">
                        <tr>
                            <th class="py-2 px-3">Bulan</th>
                            <th class="py-2 px-3 text-right">Toko Baru</th>
                            <th class="py-2 px-3 text-right">Penerimaan Bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($analytics['trend_12m'] as $row)
                            <tr>
                                <td class="py-2 px-3 font-medium text-slate-800">{{ $row['label'] }}</td>
                                <td class="py-2 px-3 text-right text-slate-600">{{ number_format($row['new_stores']) }}</td>
                                <td class="py-2 px-3 text-right font-semibold text-emerald-700">Rp {{ number_format($row['net_revenue'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</div>
