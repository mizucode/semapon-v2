<div class="space-y-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Monitoring Sistem</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">Status runtime aplikasi, koneksi database, antrean pekerjaan, ruang penyimpanan, dan log error terbaru.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="Database ({{ $dbDriver }})"
            :value="$dbStatus"
            :valueClass="$dbStatus === 'OK' ? 'text-emerald-600' : 'text-rose-600'"
            icon="database"
            :description="$dbLatencyMs !== null ? 'Latensi ' . $dbLatencyMs . ' ms' : 'Tidak terhubung'"
        />
        <x-stat-card
            label="Antrean ({{ $queueDriver }})"
            :value="number_format($pendingJobs)"
            icon="layers"
            :description="$failedJobs . ' pekerjaan gagal'"
        />
        <x-stat-card
            label="Ruang Penyimpanan"
            :value="$freeGb !== null ? $freeGb . ' GB' : '—'"
            icon="hard-drive"
            :description="$totalGb !== null ? 'Bebas dari ' . $totalGb . ' GB' : 'Tidak tersedia'"
        />
        <x-stat-card
            label="Runtime Aplikasi"
            :value="'PHP ' . $phpVersion"
            icon="cpu"
            :description="'Laravel ' . $laravelVersion . ' (' . $environment . ')'"
        />
    </div>

    <x-card rounded="rounded-2xl">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Detail Konfigurasi Runtime</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                <span class="text-2xs text-slate-400 uppercase block">Cache Driver</span>
                <strong class="text-slate-800">{{ $cacheDriver }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                <span class="text-2xs text-slate-400 uppercase block">Queue Driver</span>
                <strong class="text-slate-800">{{ $queueDriver }}</strong>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70">
                <span class="text-2xs text-slate-400 uppercase block">Environment</span>
                <strong class="text-slate-800 uppercase">{{ $environment }}</strong>
            </div>
        </div>
    </x-card>

    <x-card rounded="rounded-2xl">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Log Aplikasi Terbaru (storage/logs/laravel.log)</h2>
        @if (empty($logLines))
            <p class="text-xs text-slate-400 py-4 text-center">File log kosong atau tidak ditemukan.</p>
        @else
            <pre class="text-[11px] font-mono bg-slate-900 text-slate-100 p-4 rounded-xl overflow-x-auto max-h-80 leading-relaxed">{{ implode("\n", $logLines) }}</pre>
        @endif
    </x-card>
</div>
