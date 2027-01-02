<div class="max-w-xl mx-auto space-y-4 pb-6">
    <!-- User Profile & Store Card -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-full bg-primary-600 text-white overflow-hidden flex items-center justify-center font-bold text-base shrink-0">
                    @if(!empty($user?->avatar_path))
                        <img src="{{ asset('storage/' . $user->avatar_path) }}" alt="{{ $user->name ?? 'Avatar' }}" class="w-full h-full object-cover">
                    @else
                        {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900 truncate">{{ $user->name ?? 'Pengguna SEMAPON' }}</h2>
                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-slate-100 text-slate-600 capitalize shrink-0">
                            {{ $role }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 truncate mt-0.5">{{ $user->email ?? '-' }}</p>
                </div>
            </div>

            @if($store)
                @if($role === 'owner')
                    <a href="{{ route('subscriptions.index') }}" wire:navigate class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/60 hover:bg-slate-100 active:bg-slate-200/70 transition-colors">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="store" class="w-4 h-4 text-slate-500 shrink-0"></i>
                            <span class="text-xs font-semibold text-slate-700 truncate">{{ $store->name }}</span>
                        </div>
                        <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 shrink-0">
                            Paket {{ $store?->getPlanModel()?->name ?? 'Free' }}
                        </span>
                    </a>
                @else
                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200/60">
                        <div class="flex items-center gap-2 min-w-0">
                            <i data-lucide="store" class="w-4 h-4 text-slate-500 shrink-0"></i>
                            <span class="text-xs font-semibold text-slate-700 truncate">{{ $store->name }}</span>
                        </div>
                        @if($role !== 'technician')
                            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/70 shrink-0">
                                Paket {{ $store?->getPlanModel()?->name ?? 'Free' }}
                            </span>
                        @endif
                    </div>
                @endif
            @endif
        </div>

        <div class="divide-y divide-slate-100 border-t border-slate-100">
            <a href="{{ route('profile') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                        <i data-lucide="user-circle" class="w-4 h-4"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-800 truncate">Kelola Profil & Kata Sandi</span>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
            </a>

            @if($role === 'owner')
                <a href="{{ route('settings.store') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                            <i data-lucide="settings" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Pengaturan Toko</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <a href="{{ route('subscriptions.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-yellow-50 text-yellow-600 flex items-center justify-center shrink-0">
                            <i data-lucide="credit-card" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Paket Langganan</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            @endif
            @if($role !== 'technician')
                <a href="{{ route('guide') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center shrink-0">
                            <i data-lucide="book-open" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Panduan Penggunaan</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            @endif
        </div>
    </div>

    @if ($role === 'technician')
        <div class="rounded-xl bg-white p-3">
            @include('components.layouts.partials.navigation-links', ['isMobile' => true, 'role' => $role])
        </div>
    @else
    <!-- Section 1: Operasional Servis -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-100">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Operasional Servis</span>
        </div>
        <div class="divide-y divide-slate-100">
            <!-- Order Servis -->
            <a href="{{ route('orders.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                        <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-800 truncate">Orderan Servis</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($activeOrdersCount > 0)
                        <span class="px-2 py-0.5 text-2xs font-bold rounded-full bg-blue-100 text-blue-700">
                            {{ $activeOrdersCount }} Aktif
                        </span>
                    @endif
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                </div>
            </a>

            <!-- Katalog Layanan -->
            <a href="{{ route('services.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center shrink-0">
                        <i data-lucide="sparkles" class="w-4 h-4"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-800 truncate">Katalog Layanan</span>
                </div>
                <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
            </a>

            @if($role !== 'technician')
                <!-- Pelanggan -->
                <a href="{{ route('customers.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <i data-lucide="users" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Pelanggan</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            @endif

            @if($role === 'owner')
                <!-- Teknisi & Komisi -->
                <a href="{{ route('technicians.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                            <i data-lucide="user-cog" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Manajemen Teknisi</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            @endif
        </div>
    </div>

    <!-- Section 2: Inventaris & Pengadaan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-100">
            <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Inventaris & Sparepart</span>
        </div>
        <div class="divide-y divide-slate-100">
            <!-- Produk & Sparepart -->
            <a href="{{ route('inventory.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i data-lucide="cpu" class="w-4 h-4"></i>
                    </div>
                    <span class="text-sm font-semibold text-slate-800 truncate">Kelola Produk</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    @if($lowStockCount > 0)
                        <span class="px-2 py-0.5 text-2xs font-bold rounded-full bg-rose-100 text-rose-700">
                            {{ $lowStockCount }} Menipis
                        </span>
                    @endif
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400"></i>
                </div>
            </a>
        </div>
    </div>

    @if($role === 'owner')
        <!-- Section 3: Keuangan (Owner Only) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-100">
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Keuangan</span>
            </div>
            <div class="divide-y divide-slate-100">
                <!-- Ringkasan Kas -->
                <a href="{{ route('finances.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="wallet" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Ringkasan Kas</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <!-- Pemasukan -->
                <a href="{{ route('finances.income') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                            <i data-lucide="arrow-down-left" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Pemasukan</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <!-- Pengeluaran -->
                <a href="{{ route('finances.expenses') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Pengeluaran</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            </div>
        </div>

        <!-- Section 3b: Laporan (Owner Only) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-100">
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Laporan</span>
            </div>
            <div class="divide-y divide-slate-100">
                <a href="{{ route('reports.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Ringkasan Servis</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <a href="{{ route('reports.technicians') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <i data-lucide="award" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Kinerja Teknisi</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <a href="{{ route('reports.inventory') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <i data-lucide="package" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Valuasi Inventaris</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                <a href="{{ route('reports.financial') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Arus Kas</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>
            </div>
        </div>
    @endif

    @if($role !== 'technician')
        <!-- Section 4: Pengaturan & Sistem -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-4 py-2.5 bg-slate-50/80 border-b border-slate-100">
                <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">Bantuan</span>
            </div>
            <div class="divide-y divide-slate-100">
                <!-- Pengingat & Notifikasi -->
                <a href="{{ route('notifications.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-800 truncate">Notifikasi & Pengingat</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                </a>

                @if($role === 'owner')
                    <!-- Log Aktivitas -->
                    <a href="{{ route('activity-logs.index') }}" wire:navigate class="flex items-center justify-between px-4 py-3 hover:bg-slate-50 active:bg-slate-100 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                <i data-lucide="history" class="w-4 h-4"></i>
                            </div>
                            <span class="text-sm font-semibold text-slate-800 truncate">Log Aktivitas</span>
                        </div>
                        <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    </a>
                @endif
            </div>
        </div>
    @endif

    @endif
    <!-- Tombol Keluar Aplikasi (Logout) -->
    <div class="pt-2">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 active:bg-rose-100 font-semibold text-sm shadow-xs transition-colors"
            >
                <i data-lucide="log-out" class="w-4 h-4"></i>
                <span>Keluar dari Aplikasi</span>
            </button>
        </form>
        <p class="text-center text-3xs text-slate-400 mt-3 font-medium">
            SEMAPON Mobile v1.0.0 • Sistem Manajemen Servis HP
        </p>
    </div>
</div>
