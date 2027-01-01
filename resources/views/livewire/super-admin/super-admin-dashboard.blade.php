<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="px-2.5 py-0.5 rounded-full text-2xs font-extrabold uppercase tracking-wider bg-rose-600 text-white">
                    Super Admin
                </span>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Platform Control Center</h1>
            </div>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Ringkasan operasional platform SEMAPON, toko komersial, pengguna, dan aktivitas Superadmin.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button variant="outline" size="sm" icon="building-2" href="{{ route('superadmin.stores') }}" wire:navigate>
                Kelola Toko
            </x-button>
            <x-button variant="outline" size="sm" icon="users" href="{{ route('superadmin.users') }}" wire:navigate>
                Kelola Pengguna
            </x-button>
        </div>
    </div>

    <!-- Platform KPI Overview -->
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="Total Toko Komersial"
            :value="number_format($overview['total_tenants'])"
            icon="building-2"
            :description="$overview['active_tenants'] . ' Aktif · ' . $overview['suspended_tenants'] . ' Ditangguhkan'"
        />
        <x-stat-card
            label="MRR Terverifikasi"
            :value="'Rp ' . number_format($overview['mrr'], 0, ',', '.')"
            valueClass="text-emerald-600 text-lg! sm:text-2xl!"
            icon="trending-up"
            description="Pendapatan bulanan dari invoice langganan aktif"
        />
        <x-stat-card
            label="Toko Trial Aktif"
            :value="number_format($overview['trial_tenants'])"
            valueClass="text-sky-600"
            icon="sparkles"
            :description="$overview['expiring_soon_tenants'] . ' segera berakhir (7 hari)'"
        />
        <x-stat-card
            label="Total Pengguna"
            :value="number_format($overview['total_users'])"
            icon="users"
            description="Owner, Admin, Teknisi & Platform"
        />
        <x-stat-card
            label="Invoice Tertunda"
            :value="number_format($overview['pending_invoices'])"
            valueClass="text-amber-600"
            icon="receipt"
            description="Menunggu pembayaran Midtrans"
        />
        <x-stat-card
            label="Total Order Servis"
            :value="number_format($overview['total_orders'])"
            valueClass="text-indigo-600"
            icon="wrench"
            description="Volume agregat seluruh toko"
        />
    </div>

    <!-- Secondary Overview Panels: Expiring Stores & Recent Super Admin Logs -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <x-card rounded="rounded-2xl">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="clock" class="w-4 h-4 text-amber-500"></i>
                    <span>Mendekati Jatuh Tempo (7 Hari)</span>
                </h2>
                <a href="{{ route('superadmin.stores') }}" wire:navigate class="text-xs font-semibold text-primary-600 hover:text-primary-700">
                    Lihat Semua →
                </a>
            </div>

            @if ($expiringStores->isEmpty())
                <p class="text-xs text-slate-400 py-4 text-center">Tidak ada toko yang mendekati jatuh tempo dalam 7 hari ke depan.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($expiringStores as $expStore)
                        @php
                            $expDate = $expStore->subscription_ends_at ?? $expStore->trial_ends_at;
                        @endphp
                        <div class="py-2.5 flex items-center justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-semibold text-slate-800 truncate">{{ $expStore->name }}</p>
                                <p class="text-2xs text-slate-400 truncate">{{ $expStore->owner?->name ?? '-' }} · Paket {{ ucfirst($expStore->plan) }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-2xs font-semibold bg-amber-100 text-amber-700 shrink-0 tabular-nums">
                                {{ $expDate?->translatedFormat('d M Y') ?? '-' }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        <x-card rounded="rounded-2xl">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i data-lucide="history" class="w-4 h-4 text-slate-500"></i>
                    <span>Aktivitas Superadmin Terbaru</span>
                </h2>
                <a href="{{ route('superadmin.activity-logs') }}" wire:navigate class="text-xs font-semibold text-primary-600 hover:text-primary-700">
                    Semua Log →
                </a>
            </div>

            @if ($recentLogs->isEmpty())
                <p class="text-xs text-slate-400 py-4 text-center">Belum ada catatan aktivitas Superadmin.</p>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($recentLogs as $log)
                        <div class="py-2.5 flex items-start justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-800 truncate">{{ $log->description }}</p>
                                <p class="text-2xs text-slate-400 truncate">
                                    {{ $log->actor?->name ?? 'Sistem' }}
                                    @if ($log->reason)
                                        · Alasan: {{ $log->reason }}
                                    @endif
                                </p>
                            </div>
                            <span class="text-2xs text-slate-400 shrink-0 tabular-nums">{{ $log->created_at?->diffForHumans() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>

    <!-- Filters & Search -->
    <x-card rounded="rounded-2xl">
        <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama toko, slug, nama owner, email..."
                    class="w-full pl-10 pr-10 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
                <span wire:loading wire:target="search,planFilter,statusFilter" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2">
                <select
                    wire:model.live="planFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Paket</option>
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->slug }}">{{ $plan->name }}</option>
                    @endforeach
                </select>

                <select
                    wire:model.live="statusFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Status</option>
                    <option value="active">Aktif Saja</option>
                    <option value="suspended">Ditangguhkan</option>
                </select>
            </div>
        </div>
    </x-card>

    <!-- Tenants List -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
        <!-- Desktop Table -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 uppercase text-2xs tracking-wider border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-4">Nama Toko & Slug</th>
                        <th class="py-3 px-4">Owner Toko</th>
                        <th class="py-3 px-4 text-center">Paket</th>
                        <th class="py-3 px-4">Terdaftar</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi Super Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tenants as $t)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3 px-4">
                                <span class="font-bold text-slate-900 block text-xs">{{ $t->name }}</span>
                                <span class="text-2xs text-slate-400 font-mono">/{{ $t->slug }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800 block">{{ $t->owner?->name ?? '-' }}</span>
                                <span class="text-2xs text-slate-400">{{ $t->owner?->email ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider {{ match ($t->plan) {
                                    'pro' => 'bg-purple-100 text-purple-700',
                                    'business' => 'bg-blue-100 text-blue-700',
                                    default => 'bg-slate-100 text-slate-700',
                                } }}">
                                    {{ $t->plan }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-slate-500 tabular-nums">
                                {{ $t->created_at?->translatedFormat('d M Y') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if ($t->status === 'suspended')
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700">Ditangguhkan</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700">Aktif</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                @if ($t->status === 'suspended')
                                    <x-button
                                        size="sm"
                                        variant="outline"
                                        icon="check-circle"
                                        wire:click="reviewStatusChange('{{ $t->id }}')"

                                        loading="reviewStatusChange('{{ $t->id }}')"
                                    >
                                        Aktifkan
                                    </x-button>
                                @else
                                    <x-button
                                        size="sm"
                                        variant="danger"
                                        icon="slash"
                                        wire:click="reviewStatusChange('{{ $t->id }}')"

                                        loading="reviewStatusChange('{{ $t->id }}')"
                                    >
                                        Suspend
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 px-4 text-center text-xs text-slate-400">
                                Tidak ada data tenant yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Cards -->
        <div class="sm:hidden divide-y divide-slate-100">
            @forelse ($tenants as $t)
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 text-sm truncate">{{ $t->name }}</p>
                            <p class="text-2xs text-slate-400 font-mono truncate">/{{ $t->slug }}</p>
                        </div>
                        @if ($t->status === 'suspended')
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-rose-100 text-rose-700 shrink-0">Ditangguhkan</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-700 shrink-0">Aktif</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 rounded-xl p-2.5">
                        <div class="min-w-0">
                            <span class="text-2xs text-slate-400 block">Owner</span>
                            <span class="font-semibold text-slate-800 truncate block">{{ $t->owner?->name ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-2xs text-slate-400 block">Paket</span>
                            <span class="font-bold uppercase text-slate-700">{{ $t->plan }}</span>
                        </div>
                    </div>

                    <div>
                        @if ($t->status === 'suspended')
                            <x-button
                                size="sm"
                                variant="outline"
                                icon="check-circle"
                                wire:click="reviewStatusChange('{{ $t->id }}')"

                                loading="reviewStatusChange('{{ $t->id }}')"
                                class="w-full"
                            >
                                Aktifkan Kembali
                            </x-button>
                        @else
                            <x-button
                                size="sm"
                                variant="danger"
                                icon="slash"
                                wire:click="reviewStatusChange('{{ $t->id }}')"

                                loading="reviewStatusChange('{{ $t->id }}')"
                                class="w-full"
                            >
                                Tangguhkan Toko
                            </x-button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="py-10 px-4 text-center text-xs text-slate-400">
                    Tidak ada data tenant yang cocok dengan kriteria pencarian.
                </div>
            @endforelse
        </div>

        @if ($tenants->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $tenants->links() }}
            </div>
        @endif
    </div>
</div>
