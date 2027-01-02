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
        <div class="px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Utama</div>
        <a href="{{ route('superadmin.dashboard') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/dashboard']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/dashboard']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="layout-dashboard" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Dashboard</span>
        </a>
        <a href="{{ route('superadmin.analytics') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/analytics*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/analytics*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="line-chart" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Analisis Platform</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Manajemen Pelanggan</div>
        <a href="{{ route('superadmin.stores') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/stores*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/stores*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="building-2" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Kelola Toko</span>
        </a>
        <a href="{{ route('superadmin.users') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/users*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/users*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="users" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Kelola Pengguna</span>
        </a>
        <a href="{{ route('superadmin.subscriptions') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/subscriptions*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/subscriptions*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="calendar-check" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Langganan</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Billing & Pembayaran</div>
        <a href="{{ route('superadmin.plans') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/plans*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/plans*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="credit-card" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Paket & Harga</span>
        </a>
        <a href="{{ route('superadmin.plan-limit-settings') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/plan-limit-settings']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/plan-limit-settings']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="message-square-text" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Redaksi Batas Paket</span>
        </a>
        <a href="{{ route('superadmin.invoices') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/invoices*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/invoices*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="file-text" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Invoice</span>
        </a>
        <a href="{{ route('superadmin.payments') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/payments*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/payments*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="banknote" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Pembayaran</span>
        </a>
        <a href="{{ route('superadmin.promos') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/promos*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/promos*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="ticket-percent" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Promo & Voucher</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Master Data</div>
        <a href="{{ route('superadmin.devices') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/devices*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/devices*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="smartphone" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Katalog Perangkat</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Komunikasi</div>
        <a href="{{ route('superadmin.announcements') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/announcements*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/announcements*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="megaphone" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Pengumuman</span>
        </a>
        <a href="{{ route('superadmin.tickets') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/tickets*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/tickets*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="life-buoy" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Tiket Bantuan</span>
        </a>

        <div class="{{ $sectionLabelClass }}">Sistem</div>
        <a href="{{ route('superadmin.activity-logs') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/activity-logs*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/activity-logs*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="history" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Log Aktivitas</span>
        </a>
        <a href="{{ route('superadmin.monitoring') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/monitoring*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/monitoring*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="activity" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Monitoring Sistem</span>
        </a>
        <a href="{{ route('superadmin.settings') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/settings*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/settings*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="sliders-horizontal" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Pengaturan Platform</span>
        </a>
        <a href="{{ route('superadmin.profile') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/superadmin/profile*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/superadmin/profile*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="user-cog" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Profil Saya</span>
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
                    <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/subscriptions*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="credit-card" class="w-[18px] h-[18px]"></i></span>
                    <span class="truncate">Paket Langganan</span>
                </a>
            @endif
        @endif
        <a href="{{ route('guide') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/panduan']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/panduan']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="book-open" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Panduan Penggunaan</span>
        </a>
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
            <a href="{{ Route::has('subscriptions.index') ? route('subscriptions.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/subscriptions*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/subscriptions*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="credit-card" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Paket Langganan</span>
            </a>
        @endif
        <a href="{{ route('guide') }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/panduan']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
            <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/panduan']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="book-open" class="w-[18px] h-[18px]"></i></span>
            <span class="truncate">Panduan Penggunaan</span>
        </a>
        @if($role === 'owner')
            <a href="{{ Route::has('activity-logs.index') ? route('activity-logs.index') : '#' }}" wire:navigate class="{{ $navItemClass }}" :class="isMatch(['/activity-logs*']) ? '{{ $activeClass }}' : '{{ $inactiveClass }}'">
                <span class="mr-2.5 shrink-0 transition-colors" :class="isMatch(['/activity-logs*']) ? 'text-white' : 'text-slate-400 group-hover:text-slate-600'"><i data-lucide="history" class="w-[18px] h-[18px]"></i></span>
                <span class="truncate">Log Aktivitas</span>
            </a>
        @endif
    </div>
@endif
</div>
