<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Log Aktivitas Superadmin</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Rekam jejak seluruh tindakan administratif Superadmin pada toko dan akun pengguna.</p>
        </div>
        @if ($search !== '' || $actionFilter !== '' || $storeFilter !== '' || $dateFrom !== '' || $dateTo !== '')
            <x-button variant="outline" size="sm" icon="rotate-ccw" wire:click="resetFilters">
                Reset Filter
            </x-button>
        @endif
    </div>

    <!-- Filter & Search -->
    <x-card rounded="rounded-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
            <div class="relative sm:col-span-2 lg:col-span-2">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari deskripsi, alasan, pelaku, toko..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,actionFilter,storeFilter,dateFrom,dateTo" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <select
                wire:model.live="actionFilter"
                class="w-full rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
            >
                <option value="">Semua Tindakan</option>
                <option value="store.suspended">Suspend Toko</option>
                <option value="store.reactivated">Reaktivasi Toko</option>
                <option value="store.note_updated">Catatan Toko</option>
                <option value="user.suspended">Nonaktifkan Akun</option>
                <option value="user.reactivated">Aktifkan Akun</option>
                <option value="user.password_reset_sent">Kirim Reset Password</option>
                <option value="user.sessions_revoked">Cabut Sesi</option>
            </select>

            <select
                wire:model.live="storeFilter"
                class="w-full rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
            >
                <option value="">Semua Toko</option>
                @foreach ($stores as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>

            <div class="grid grid-cols-2 gap-2">
                <input
                    type="date"
                    wire:model.live="dateFrom"
                    aria-label="Tanggal mulai"
                    class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                />
                <input
                    type="date"
                    wire:model.live="dateTo"
                    aria-label="Tanggal akhir"
                    class="w-full rounded-xl border border-slate-200 px-2.5 py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                />
            </div>
        </div>
    </x-card>

    <!-- Timeline List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        @if ($logs->isEmpty())
            <div class="py-12 px-4 text-center text-xs text-slate-400">
                Belum ada catatan aktivitas Superadmin yang sesuai dengan filter.
            </div>
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($logs as $log)
                    @php
                        $badgeClass = match (true) {
                            str_contains($log->action, 'suspended') => 'bg-rose-100 text-rose-700',
                            str_contains($log->action, 'reactivated') => 'bg-emerald-100 text-emerald-700',
                            str_contains($log->action, 'sessions_revoked') => 'bg-amber-100 text-amber-700',
                            str_contains($log->action, 'password_reset') => 'bg-indigo-100 text-indigo-700',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <div class="p-4 hover:bg-slate-50/50 transition-colors space-y-1.5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-0.5 rounded-md text-2xs font-bold font-mono {{ $badgeClass }}">
                                    {{ $log->action }}
                                </span>
                                <span class="text-xs sm:text-sm font-semibold text-slate-900">{{ $log->description }}</span>
                            </div>
                            <span class="text-2xs text-slate-400 tabular-nums shrink-0">
                                {{ $log->created_at?->translatedFormat('d M Y H:i:s') }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-2xs text-slate-500">
                            <span>Pelaku: <strong class="text-slate-700">{{ $log->actor?->name ?? 'Sistem' }}</strong></span>
                            @if ($log->store)
                                <span>Toko: <strong class="text-slate-700">{{ $log->store->name }}</strong></span>
                            @endif
                            @if ($log->ip_address)
                                <span class="font-mono">IP: {{ $log->ip_address }}</span>
                            @endif
                        </div>

                        @if ($log->reason)
                            <p class="text-xs text-slate-600 bg-slate-50 rounded-lg px-2.5 py-1.5 border border-slate-200/60">
                                <span class="font-semibold text-slate-700">Alasan:</span> {{ $log->reason }}
                            </p>
                        @endif

                        @if ($log->before_state || $log->after_state)
                            <div class="flex flex-wrap gap-2 text-2xs text-slate-500 font-mono">
                                @if ($log->before_state)
                                    <span>Sebelum: {{ json_encode($log->before_state) }}</span>
                                @endif
                                @if ($log->after_state)
                                    <span>Sesudah: {{ json_encode($log->after_state) }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($logs->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
