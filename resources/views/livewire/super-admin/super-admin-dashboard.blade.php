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
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau seluruh tenant bengkel servis HP, pertumbuhan omset platform SaaS, dan kendali penangguhan akun.</p>
        </div>
    </div>

    <!-- Platform KPI Overview -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
        <x-stat-card
            label="Total Tenant / Toko"
            :value="number_format($overview['total_tenants'])"
            icon="building-2"
            :description="$overview['active_tenants'] . ' Aktif · ' . $overview['suspended_tenants'] . ' Ditangguhkan'"
        />
        <x-stat-card
            label="Estimasi MRR Platform"
            :value="'Rp ' . number_format($overview['mrr'], 0, ',', '.')"
            valueClass="text-emerald-600 text-lg! sm:text-3xl!"
            icon="trending-up"
            description="Dari langganan bulanan aktif"
        />
        <x-stat-card
            label="Total Order Servis"
            :value="number_format($overview['total_orders'])"
            valueClass="text-indigo-600"
            icon="wrench"
            description="Volume agregat se-platform"
        />
        <x-stat-card
            label="Total Pengguna"
            :value="number_format($overview['total_users'])"
            icon="users"
            description="Owner & Teknisi"
        />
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
                    class="w-full pl-10 pr-4 py-2.5 sm:py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden placeholder:text-slate-400"
                />
            </div>

            <div class="grid grid-cols-2 sm:flex items-center gap-2">
                <select
                    wire:model.live="planFilter"
                    class="w-full sm:w-auto rounded-xl border border-slate-200 px-3 py-2.5 sm:py-2 text-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden text-slate-700"
                >
                    <option value="">Semua Paket</option>
                    <option value="starter">Starter</option>
                    <option value="business">Business</option>
                    <option value="pro">Pro</option>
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
                                <span class="text-2xs text-slate-400">/{{ $t->slug }}</span>
                            </td>

                            <td class="py-3 px-4">
                                <span class="font-medium text-slate-800 block">{{ $t->owner?->name ?? '-' }}</span>
                                <span class="text-2xs text-slate-400">{{ $t->owner?->email ?? '-' }}</span>
                            </td>

                            <td class="py-3 px-4 text-center">
                                @php
                                    $planBadges = [
                                        'starter' => 'bg-slate-100 text-slate-700',
                                        'business' => 'bg-primary-50 text-primary-700 border border-primary-200',
                                        'pro' => 'bg-purple-50 text-purple-700 border border-purple-200',
                                    ];
                                @endphp
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-2xs font-bold uppercase {{ $planBadges[$t->plan] ?? 'bg-slate-100 text-slate-700' }}">
                                    {{ $t->plan }}
                                </span>
                            </td>

                            <td class="py-3 px-4 text-slate-500 text-2xs">
                                {{ $t->created_at->format('d/m/Y') }}
                            </td>

                            <td class="py-3 px-4 text-center">
                                @if ($t->status === 'active')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-700">
                                        Aktif
                                    </span>
                                @elseif ($t->status === 'suspended')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold bg-rose-50 text-rose-700">
                                        Ditangguhkan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-600">
                                        {{ ucfirst($t->status) }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-right">
                                @if ($t->status === 'suspended')
                                    <x-button
                                        type="button"
                                        variant="success"
                                        size="sm"
                                        icon="check"
                                        wire:click="toggleSuspend('{{ $t->id }}')"
                                        wire:confirm="Aktifkan kembali toko '{{ $t->name }}'?"
                                    >
                                        Aktifkan
                                    </x-button>
                                @else
                                    <x-button
                                        type="button"
                                        variant="danger"
                                        size="sm"
                                        icon="slash"
                                        wire:click="toggleSuspend('{{ $t->id }}')"
                                        wire:confirm="Yakin ingin menangguhkan (suspend) toko '{{ $t->name }}'? Owner dan teknisi tidak akan dapat mengakses sistem."
                                    >
                                        Tangguhkan
                                    </x-button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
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
                @php
                    $planBadges = [
                        'starter' => 'bg-slate-100 text-slate-700',
                        'business' => 'bg-primary-50 text-primary-700 border border-primary-200',
                        'pro' => 'bg-purple-50 text-purple-700 border border-purple-200',
                    ];
                @endphp
                <div class="p-4 space-y-3 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="font-bold text-slate-900 text-sm block truncate">{{ $t->name }}</span>
                            <span class="text-slate-400 block truncate">/{{ $t->slug }}</span>
                        </div>
                        @if ($t->status === 'active')
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 shrink-0">Aktif</span>
                        @elseif ($t->status === 'suspended')
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 shrink-0">Ditangguhkan</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 shrink-0">{{ ucfirst($t->status) }}</span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 text-slate-600">
                        <div class="min-w-0">
                            <span class="font-medium text-slate-800 block truncate">{{ $t->owner?->name ?? '-' }}</span>
                            <span class="text-[11px] text-slate-400 block truncate">{{ $t->owner?->email ?? '-' }}</span>
                        </div>
                        <div class="text-right shrink-0 space-y-1">
                            <span class="inline-block px-2 py-0.5 rounded-full text-[11px] font-bold uppercase {{ $planBadges[$t->plan] ?? 'bg-slate-100 text-slate-700' }}">{{ $t->plan }}</span>
                            <span class="text-[11px] text-slate-400 block tabular-nums">{{ $t->created_at->format('d/m/Y') }}</span>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-slate-100">
                        @if ($t->status === 'suspended')
                            <x-button
                                type="button"
                                variant="success"
                                size="sm"
                                icon="check"
                                wire:click="toggleSuspend('{{ $t->id }}')"
                                wire:confirm="Aktifkan kembali toko '{{ $t->name }}'?"
                                class="w-full"
                            >
                                Aktifkan Toko
                            </x-button>
                        @else
                            <x-button
                                type="button"
                                variant="danger"
                                size="sm"
                                icon="slash"
                                wire:click="toggleSuspend('{{ $t->id }}')"
                                wire:confirm="Yakin ingin menangguhkan (suspend) toko '{{ $t->name }}'? Owner dan teknisi tidak akan dapat mengakses sistem."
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

