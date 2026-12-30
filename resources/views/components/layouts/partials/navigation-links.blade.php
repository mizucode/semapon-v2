@props([
    'isMobile' => false,
    'role' => 'owner',
])

@php
$navItemClass = 'flex items-center px-3 py-2 text-sm font-medium rounded-lg transition-colors group';
$activeClass = 'bg-primary-600 hover:bg-primary-700 text-white font-semibold shadow-xs';
$inactiveClass = 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
$sectionLabelClass = 'pt-4 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400';
@endphp

<div
    x-data="{
        path: @js('/' . ltrim(request()->path(), '/')),
        isMatch(prefixes) {
            return prefixes.some(p => p.endsWith('*')
                ? this.path.startsWith(p.slice(0, -1))
                : this.path === p);
        }
    }"
    x-on:livewire:navigated.document="path = window.location.pathname"
    x-on:popstate.window="path = window.location.pathname"
>
@if($role === 'super_admin')
    <div class="space-y-1">
        <div class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Super Admin</div>
        <a href="{{ Route::has('superadmin.dashboard') ? route('superadmin.dashboard') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/dashboard']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/dashboard']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Overview Platform</span>
        </a>
        <a href="{{ Route::has('superadmin.devices') ? route('superadmin.devices') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/devices*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/devices*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="smartphone" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Katalog Perangkat</span>
        </a>
        <a href="#" class="{{ $navItemClass }} {{ $inactiveClass }}">
            <span class="mr-2.5 shrink-0 text-slate-400 group-hover:text-slate-600 transition-colors"><i data-lucide="building-2" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Kelola Tenant</span>
        </a>
        <a href="#" class="{{ $navItemClass }} {{ $inactiveClass }}">
            <span class="mr-2.5 shrink-0 text-slate-400 group-hover:text-slate-600 transition-colors"><i data-lucide="credit-card" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Paket & Langganan</span>
        </a>
        <a href="#" class="{{ $navItemClass }} {{ $inactiveClass }}">
            <span class="mr-2.5 shrink-0 text-slate-400 group-hover:text-slate-600 transition-colors"><i data-lucide="line-chart" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Analisis Platform</span>
        </a>
    </div>
@elseif($role === 'technician')
    {{-- Technician Navigation --}}
    @php
        $allowedMenus = $technicianMenus ?? \App\Models\TechnicianProfile::DEFAULT_MENU_PERMISSIONS;
        $hasOperasional = count(array_intersect(['orders', 'services', 'customers', 'technicians'], $allowedMenus)) > 0;
        $hasInventaris = in_array('inventory', $allowedMenus, true);
        $hasKeuangan = in_array('finances', $allowedMenus, true);
        $hasLaporan = in_array('reports', $allowedMenus, true);
        $hasPengaturan = count(array_intersect(['notifications', 'activity_logs', 'settings', 'subscriptions'], $allowedMenus)) > 0;
    @endphp
    <div class="space-y-1">
        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/dashboard']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/dashboard']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Dashboard</span>
        </a>

        @if($hasOperasional)
            <div class="{{ $sectionLabelClass }}">Operasional Servis</div>

            @if(in_array('orders', $allowedMenus, true))
                <a href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/orders*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/orders*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="clipboard-list" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Orderan Servis</span>
                </a>
            @endif

            @if(in_array('services', $allowedMenus, true))
                <a href="{{ Route::has('services.index') ? route('services.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/services*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/services*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="sparkles" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Katalog Layanan</span>
                </a>
            @endif

            @if(in_array('customers', $allowedMenus, true))
                <a href="{{ Route::has('customers.index') ? route('customers.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/customers*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/customers*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="users" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Pelanggan</span>
                </a>
            @endif

            @if(in_array('technicians', $allowedMenus, true))
                <a href="{{ Route::has('technicians.index') ? route('technicians.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/technicians*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/technicians*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="user-cog" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Manajemen Teknisi</span>
                </a>
            @endif
        @endif

        @if($hasInventaris)
            <div class="{{ $sectionLabelClass }}">Inventaris & Barang</div>

            <a href="{{ Route::has('inventory.index') ? route('inventory.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/inventory*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/inventory*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="cpu" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Kelola Produk</span>
            </a>
        @endif

        @if($hasKeuangan)
            <div class="{{ $sectionLabelClass }}">Keuangan</div>

            <a href="{{ Route::has('finances.index') ? route('finances.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="wallet" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Ringkasan Kas</span>
            </a>

            <a href="{{ Route::has('finances.income') ? route('finances.income') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances/income']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances/income']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="arrow-down-left" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Pemasukan</span>
            </a>

            <a href="{{ Route::has('finances.expenses') ? route('finances.expenses') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances/expenses']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances/expenses']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="arrow-up-right" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Pengeluaran</span>
            </a>
        @endif

        @if($hasLaporan)
            <div class="{{ $sectionLabelClass }}">Laporan</div>

            <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="clipboard-check" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Ringkasan Servis</span>
            </a>

            <a href="{{ Route::has('reports.technicians') ? route('reports.technicians') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/technicians']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/technicians']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="award" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Kinerja Teknisi</span>
            </a>

            <a href="{{ Route::has('reports.inventory') ? route('reports.inventory') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/inventory']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/inventory']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="package" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Valuasi Inventaris</span>
            </a>

            <a href="{{ Route::has('reports.financial') ? route('reports.financial') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/cash-flow']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/cash-flow']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="bar-chart-3" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Arus Kas</span>
            </a>
        @endif

        @if($hasPengaturan)
            <div class="{{ $sectionLabelClass }}">Pengaturan</div>

            @if(in_array('notifications', $allowedMenus, true))
                <a href="{{ Route::has('notifications.index') ? route('notifications.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/notifications*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/notifications*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="bell" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Notifikasi</span>
                </a>
            @endif

            @if(in_array('activity_logs', $allowedMenus, true))
                <a href="{{ Route::has('activity-logs.index') ? route('activity-logs.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/activity-logs*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/activity-logs*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="history" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Log Aktivitas</span>
                </a>
            @endif

            @if(in_array('settings', $allowedMenus, true))
                <a href="{{ Route::has('settings.store') ? route('settings.store') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/settings*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/settings*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="settings" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Pengaturan Toko</span>
                </a>
            @endif

            @if(in_array('subscriptions', $allowedMenus, true))
                <a href="{{ Route::has('subscriptions.index') ? route('subscriptions.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/subscriptions*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/subscriptions*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="sparkle" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Paket Langganan</span>
                </a>
            @endif
        @endif
    </div>
@else
    {{-- Owner & Admin Default Navigation --}}
    <div class="space-y-1">
        <a href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/dashboard']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/dashboard']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Dashboard</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Operasional Servis</div>

        <a href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/orders*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/orders*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="clipboard-list" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Orderan Servis</span>
        </a>

        <a href="{{ Route::has('services.index') ? route('services.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/services*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/services*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="sparkles" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Katalog Layanan</span>
        </a>

        <a href="{{ Route::has('customers.index') ? route('customers.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/customers*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/customers*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="users" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Pelanggan</span>
        </a>

        @if($role === 'owner')
            <a href="{{ Route::has('technicians.index') ? route('technicians.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/technicians*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/technicians*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="user-cog" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Manajemen Teknisi</span>
            </a>
        @endif

        <div class="{{ $sectionLabelClass }}">Inventaris & Barang</div>

        <a href="{{ Route::has('inventory.index') ? route('inventory.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/inventory*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/inventory*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="cpu" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Kelola Produk</span>
        </a>

        @if($role === 'owner')
            <div class="{{ $sectionLabelClass }}">Keuangan</div>

            <a href="{{ Route::has('finances.index') ? route('finances.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="wallet" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Ringkasan Kas</span>
            </a>

            <a href="{{ Route::has('finances.income') ? route('finances.income') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances/income']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances/income']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="arrow-down-left" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Pemasukan</span>
            </a>

            <a href="{{ Route::has('finances.expenses') ? route('finances.expenses') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/finances/expenses']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/finances/expenses']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="arrow-up-right" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Pengeluaran</span>
            </a>

            <div class="{{ $sectionLabelClass }}">Laporan</div>

            <a href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="clipboard-check" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Ringkasan Servis</span>
            </a>

            <a href="{{ Route::has('reports.technicians') ? route('reports.technicians') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/technicians']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/technicians']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="award" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Kinerja Teknisi</span>
            </a>

            <a href="{{ Route::has('reports.inventory') ? route('reports.inventory') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/inventory']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/inventory']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="package" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Valuasi Inventaris</span>
            </a>

            <a href="{{ Route::has('reports.financial') ? route('reports.financial') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/reports/cash-flow']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/reports/cash-flow']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="bar-chart-3" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Arus Kas</span>
            </a>

            <div class="{{ $sectionLabelClass }}">Pengaturan</div>

            <a href="{{ Route::has('settings.store') ? route('settings.store') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/settings*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/settings*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="settings" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Pengaturan Toko</span>
            </a>
            <a href="{{ Route::has('activity-logs.index') ? route('activity-logs.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/activity-logs*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/activity-logs*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="history" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Log Aktivitas</span>
            </a>
            <a href="{{ Route::has('subscriptions.index') ? route('subscriptions.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/subscriptions*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/subscriptions*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="sparkle" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Paket Langganan</span>
            </a>
        @endif
    </div>
@endif
</div>
