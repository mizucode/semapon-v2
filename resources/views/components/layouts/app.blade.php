@props([
    'title' => null,
    'header' => null,
    'breadcrumbs' => [],
    'role' => null, // super_admin, owner, admin, technician
])

@php
    $tenantContext = app(\App\Services\TenantContext::class);
    $authUser = auth()->user();
    $currentRole = $role
        ?? $activeRole
        ?? $tenantContext->getRole()
        ?? ($authUser && $authUser->isSuperAdmin() ? 'super_admin' : 'owner');
    $currentStore = $activeStore ?? $tenantContext->getStore();
@endphp

<x-layouts.base :title="$title ? $title . ' — SEMAPON' : 'SEMAPON — Sistem Manajemen Servis HP'">
    <div
        x-data="{
            mobileMenuOpen: false,
            notificationsOpen: false,
            userDropdownOpen: false
        }"
        class="min-h-full lg:h-screen lg:overflow-hidden flex flex-col lg:flex-row bg-slate-50"
    >
        <x-plan-limit-modal :is-owner="$currentRole === 'owner'" />

        <!-- Mobile Drawer Backdrop -->
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition-opacity ease-linear duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-300"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/60 z-40 lg:hidden"
            @click="mobileMenuOpen = false"
        ></div>

        <!-- Mobile Drawer -->
        <div
            x-show="mobileMenuOpen"
            x-cloak
            x-transition:enter="transition ease-in-out duration-300 transform"
            x-transition:enter-start="-translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in-out duration-300 transform"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="-translate-x-full"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-2xl flex flex-col lg:hidden border-r border-slate-200"
        >
            <!-- Drawer Header -->
            <div class="h-16 flex items-center justify-between px-4 border-b border-slate-100">
                <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center">
                    <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-7 w-auto">
                </a>
                <button
                    type="button"
                    @click="mobileMenuOpen = false"
                    class="p-2 text-slate-400 hover:text-slate-600 rounded-lg hover:bg-slate-100 transition-colors"
                >
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <!-- Drawer Navigation -->
            <div class="flex-1 overflow-y-auto no-scrollbar px-3 py-4 space-y-1">
                @include('components.layouts.partials.navigation-links', ['isMobile' => true, 'role' => $currentRole])
            </div>

            <!-- Drawer Footer -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/50 space-y-3">
                <div class="flex items-center space-x-3">
                    <div class="w-9 h-9 rounded-full bg-primary-100 text-primary-700 overflow-hidden flex items-center justify-center font-bold text-sm shrink-0">
                        @if(!empty(auth()->user()?->avatar_path))
                            <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="{{ auth()->user()->name ?? 'Avatar' }}" class="w-full h-full object-cover">
                        @else
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name ?? 'User SEMAPON' }}</p>
                        <p class="text-2xs text-slate-500 capitalize">{{ $currentRole }}</p>
                    </div>
                </div>
                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-xs">
                    <a href="{{ route('profile') }}" class="text-slate-600 hover:text-primary-600 font-medium flex items-center">
                        <i data-lucide="user" class="w-3.5 h-3.5 mr-1.5 text-slate-400"></i>
                        Profil
                    </a>
                    <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}" class="inline">
                        @csrf
                        <button type="submit" class="text-rose-600 hover:text-rose-700 font-medium flex items-center">
                            <i data-lucide="log-out" class="w-3.5 h-3.5 mr-1 text-rose-500"></i>
                            Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Desktop Sidebar (Persisted across wire:navigate to prevent flicker) -->
        @persist('desktop-sidebar')
            <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:shrink-0 bg-white border-r border-slate-200/80 lg:h-screen lg:sticky lg:top-0">
                <!-- Sidebar Header / Brand -->
                <div class="h-16 shrink-0 flex items-center px-5 border-b border-slate-100">
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center">
                        <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-7 w-auto">
                    </a>
                </div>

                <!-- Sidebar Navigation Links -->
                <div id="desktop-sidebar-nav" class="flex-1 overflow-y-auto no-scrollbar px-3 py-4 space-y-1">
                    @include('components.layouts.partials.navigation-links', ['isMobile' => false, 'role' => $currentRole])
                </div>

                <!-- Sidebar Footer / Store Switcher & Account -->
                <div class="p-3 shrink-0 border-t border-slate-100">
                    @if($currentRole === 'super_admin')
                        <div class="bg-slate-50 rounded-lg p-3 border border-slate-200/70 flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-xs shrink-0">
                                <i data-lucide="shield-check" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate">SEMAPON Platform</p>
                                <p class="text-2xs text-rose-600 font-medium">Super Admin</p>
                            </div>
                        </div>
                    @elseif($currentRole === 'owner' && Route::has('subscriptions.index'))
                        <a
                            href="{{ route('subscriptions.index') }}"
                            wire:navigate
                            class="bg-slate-50 hover:bg-slate-100 active:bg-slate-200/70 rounded-lg p-3 border border-slate-200/70 hover:border-slate-300/80 flex items-center space-x-3 transition-colors"
                            title="Kelola Paket Langganan"
                        >
                            <div class="w-8 h-8 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                                <i data-lucide="store" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ $currentStore->name ?? 'Toko Anda' }}</p>
                                <p class="text-2xs text-emerald-600 font-medium">Paket {{ $currentStore?->getPlanModel()?->name ?? 'Free' }}</p>
                            </div>
                            <i data-lucide="chevron-right" class="w-4 h-4 text-slate-400 shrink-0"></i>
                        </a>
                    @else
                        <div class="bg-slate-50 rounded-lg p-3 border border-slate-200/70 flex items-center space-x-3">
                            <div class="w-8 h-8 rounded-lg bg-primary-100 text-primary-700 flex items-center justify-center font-bold text-xs shrink-0">
                                <i data-lucide="store" class="w-4 h-4"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ $currentStore->name ?? 'Toko Anda' }}</p>
                                @if($currentRole === 'technician')
                                    <p class="text-2xs text-slate-500 font-medium">Akun Teknisi</p>
                                @else
                                    <p class="text-2xs text-emerald-600 font-medium">Paket {{ $currentStore?->getPlanModel()?->name ?? 'Free' }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </aside>
        @endpersist

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 lg:h-screen lg:overflow-y-auto no-scrollbar pb-20 lg:pb-0">
            @if($currentRole === 'super_admin')
                <!-- Mobile Top Bar (Super Admin) -->
                <header class="lg:hidden flex h-14 shrink-0 bg-white/95 backdrop-blur-xs border-b border-slate-200/80 px-4 items-center justify-between sticky top-0 z-30">
                    <div class="flex items-center space-x-2.5 min-w-0">
                        <button
                            type="button"
                            @click="mobileMenuOpen = true"
                            class="p-2 -ml-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors"
                            aria-label="Buka Menu"
                        >
                            <i data-lucide="menu" class="w-5 h-5"></i>
                        </button>
                        <span class="px-2 py-0.5 rounded-full text-2xs font-extrabold uppercase tracking-wider bg-rose-600 text-white">Super Admin</span>
                    </div>
                    <a href="{{ route('superadmin.profile') }}" wire:navigate class="text-xs font-medium text-slate-600 hover:text-slate-900 truncate max-w-[140px]">
                        {{ $authUser?->name ?? 'Profil' }}
                    </a>
                </header>
            @endif

            <!-- Top Header (Desktop only; hidden in mobile / Android mode) -->
            <header class="hidden lg:flex h-16 shrink-0 bg-white/95 backdrop-blur-xs border-b border-slate-200/80 px-4 sm:px-6 items-center justify-between sticky top-0 z-30">
                <div class="flex items-center space-x-3 min-w-0">
                    <!-- Mobile Hamburger -->
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        class="p-2 -ml-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-lg lg:hidden transition-colors"
                        aria-label="Buka Menu"
                    >
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>

                    <!-- Breadcrumbs -->
                    <nav class="flex items-center text-xs font-medium text-slate-500 truncate" aria-label="Breadcrumb">
                        <ol class="inline-flex items-center space-x-1.5 truncate">
                            <li class="inline-flex items-center">
                                <a href="{{ $currentRole === 'super_admin' ? route('superadmin.dashboard') : (Route::has('dashboard') ? route('dashboard') : url('/')) }}" wire:navigate class="hover:text-slate-800 flex items-center">
                                    <i data-lucide="home" class="w-3.5 h-3.5 mr-1"></i>
                                    <span>Beranda</span>
                                </a>
                            </li>
                            @foreach($breadcrumbs as $breadcrumb)
                                <li class="inline-flex items-center space-x-1.5">
                                    <i data-lucide="chevron-right" class="w-3 h-3 text-slate-300"></i>
                                    @if(!empty($breadcrumb['url']))
                                        <a href="{{ $breadcrumb['url'] }}" wire:navigate class="hover:text-slate-800 truncate">{{ $breadcrumb['label'] }}</a>
                                    @else
                                        <span class="text-slate-800 font-semibold truncate">{{ $breadcrumb['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </nav>
                </div>

                <!-- Right Header Actions -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    @if(! in_array($currentRole, ['technician', 'super_admin'], true))
                        @php
                            $bellStoreId = app(\App\Services\TenantContext::class)->getStoreId();
                            $bellUnreadCount = $bellStoreId
                                ? \App\Models\Reminder::withoutGlobalScopes()->where('store_id', $bellStoreId)->where('is_read', false)->count()
                                : 0;
                            $bellItems = $bellStoreId
                                ? \App\Models\Reminder::withoutGlobalScopes()->where('store_id', $bellStoreId)->orderBy('is_read')->latest()->limit(5)->get()
                                : collect();
                        @endphp
                        <!-- Notifications Dropdown -->
                        <div class="relative" x-data="{ open: false }">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="relative p-2 text-slate-500 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition-colors"
                                aria-label="Notifikasi"
                            >
                                <i data-lucide="bell" class="w-5 h-5"></i>
                                @if ($bellUnreadCount > 0)
                                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white"></span>
                                @endif
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="transform opacity-0 scale-95"
                                x-transition:enter-end="transform opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="transform opacity-100 scale-100"
                                x-transition:leave-end="transform opacity-0 scale-95"
                                class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50"
                            >
                                <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                                    <h4 class="text-xs font-semibold text-slate-800">Notifikasi & Pengingat</h4>
                                    <span class="text-2xs bg-primary-50 text-primary-700 px-2 py-0.5 rounded-full font-medium">
                                        {{ $bellUnreadCount > 0 ? "{$bellUnreadCount} Baru" : 'Terbaca' }}
                                    </span>
                                </div>
                                <div class="py-1 divide-y divide-slate-50 max-h-72 overflow-y-auto">
                                    @forelse ($bellItems as $bellItem)
                                        @php
                                            $bellUrl = ($bellItem->reference_type === 'service_order' && $bellItem->reference_id && Route::has('orders.show'))
                                                ? route('orders.show', $bellItem->reference_id)
                                                : (Route::has('notifications.index') ? route('notifications.index') : '#');
                                            $bellStyle = match ($bellItem->type) {
                                                'status_changed' => ['icon' => 'refresh-cw', 'class' => 'bg-blue-100 text-blue-700'],
                                                'overdue_order' => ['icon' => 'clock', 'class' => 'bg-rose-100 text-rose-700'],
                                                'ready_unpicked' => ['icon' => 'clock', 'class' => 'bg-amber-100 text-amber-700'],
                                                'low_stock' => ['icon' => 'package-x', 'class' => 'bg-rose-100 text-rose-700'],
                                                'tech_assigned' => ['icon' => 'wrench', 'class' => 'bg-indigo-100 text-indigo-700'],
                                                default => ['icon' => 'bell', 'class' => 'bg-slate-100 text-slate-700'],
                                            };
                                        @endphp
                                        <a href="{{ $bellUrl }}" class="block px-4 py-3 hover:bg-slate-50 transition-colors {{ $bellItem->is_read ? 'opacity-70' : '' }}">
                                            <div class="flex items-start space-x-2.5">
                                                <div class="w-7 h-7 rounded-lg {{ $bellStyle['class'] }} flex items-center justify-center shrink-0 mt-0.5">
                                                    <i data-lucide="{{ $bellStyle['icon'] }}" class="w-3.5 h-3.5"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="text-xs font-medium text-slate-800 leading-snug truncate">{{ $bellItem->title }}</p>
                                                    <p class="text-2xs text-slate-400 mt-0.5 line-clamp-2">{{ $bellItem->message }}</p>
                                                </div>
                                            </div>
                                        </a>
                                    @empty
                                        <div class="px-4 py-6 text-center text-xs text-slate-400">
                                            Belum ada notifikasi baru.
                                        </div>
                                    @endforelse
                                </div>
                                <div class="px-4 py-2 border-t border-slate-100 text-center">
                                    <a href="{{ Route::has('notifications.index') ? route('notifications.index') : '#' }}" class="text-2xs font-semibold text-primary-600 hover:text-primary-700">
                                        Buka Semua Pengingat & Notifikasi →
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- User Profile Dropdown -->
                    <div class="relative" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            @click.outside="open = false"
                            class="flex items-center space-x-2 p-1.5 hover:bg-slate-100 rounded-xl transition-colors"
                        >
                            <div class="w-8 h-8 rounded-full bg-primary-600 text-white overflow-hidden flex items-center justify-center font-bold text-xs shadow-2xs shrink-0">
                                @if(!empty(auth()->user()?->avatar_path))
                                    <img src="{{ asset('storage/' . auth()->user()->avatar_path) }}" alt="{{ auth()->user()->name ?? 'Avatar' }}" class="w-full h-full object-cover">
                                @else
                                    {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                                @endif
                            </div>
                            <span class="hidden md:inline-block text-xs font-medium text-slate-700 max-w-[120px] truncate">
                                {{ auth()->user()->name ?? 'Akun Saya' }}
                            </span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400"></i>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-52 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-50"
                        >
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="text-xs font-semibold text-slate-800 truncate">{{ auth()->user()->name ?? 'User' }}</p>
                                <p class="text-2xs text-slate-400 truncate">{{ auth()->user()->email ?? 'user@semapon.com' }}</p>
                            </div>
                            <a href="{{ $currentRole === 'super_admin' ? route('superadmin.profile') : route('profile') }}" class="flex items-center px-4 py-2 text-xs text-slate-600 hover:bg-slate-50 transition-colors">
                                <i data-lucide="user" class="w-4 h-4 mr-2 text-slate-400"></i>
                                Profil & Keamanan
                            </a>
                            @if($currentRole === 'owner')
                                <a href="{{ Route::has('settings.store') ? route('settings.store') : '#' }}" class="flex items-center px-4 py-2 text-xs text-slate-600 hover:bg-slate-50 transition-colors">
                                    <i data-lucide="settings" class="w-4 h-4 mr-2 text-slate-400"></i>
                                    Pengaturan Toko
                                </a>
                            @endif
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ Route::has('logout') ? route('logout') : '#' }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 transition-colors">
                                    <i data-lucide="log-out" class="w-4 h-4 mr-2 text-rose-500"></i>
                                    Keluar Aplikasi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Title / Subheader (Optional) -->
            @if($header)
                <div class="bg-white border-b border-slate-200/60 px-4 sm:px-6 py-4">
                    {{ $header }}
                </div>
            @endif

            <!-- Main Content View -->
            <main class="flex-1 p-4 sm:p-5 max-w-7xl w-full mx-auto">
                {{ $slot }}
            </main>
        </div>

        <!-- Mobile Bottom Navigation Bar (Sticky & Persisted) -->
        @persist('mobile-bottom-nav')
            <nav
                x-data="{ path: @js('/' . ltrim(request()->path(), '/')) }"
                x-on:livewire:navigated.document="path = window.location.pathname"
                x-on:popstate.window="path = window.location.pathname"
                class="lg:hidden fixed bottom-0 inset-x-0 bg-white/95 backdrop-blur-xs border-t border-slate-200/80 z-30 px-1 pt-1.5 pb-[calc(0.375rem+env(safe-area-inset-bottom))] shadow-[0_-4px_16px_-4px_rgba(15,23,42,0.06)]"
            >
                @if($currentRole === 'super_admin')
                    <div class="grid grid-cols-5 items-center text-center">
                        <a
                            href="{{ route('superadmin.dashboard') }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path === '/superadmin/dashboard' ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path === '/superadmin/dashboard' ? 'bg-primary-50' : ''">
                                <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Dashboard</span>
                        </a>
                        <a
                            href="{{ route('superadmin.stores') }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path.startsWith('/superadmin/stores') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/superadmin/stores') ? 'bg-primary-50' : ''">
                                <i data-lucide="building-2" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Toko</span>
                        </a>
                        <a
                            href="{{ route('superadmin.users') }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path.startsWith('/superadmin/users') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/superadmin/users') ? 'bg-primary-50' : ''">
                                <i data-lucide="users" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Pengguna</span>
                        </a>
                        <a
                            href="{{ route('superadmin.devices') }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path.startsWith('/superadmin/devices') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/superadmin/devices') ? 'bg-primary-50' : ''">
                                <i data-lucide="smartphone" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Katalog</span>
                        </a>
                        <a
                            href="{{ route('superadmin.activity-logs') }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path.startsWith('/superadmin/activity-logs') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/superadmin/activity-logs') ? 'bg-primary-50' : ''">
                                <i data-lucide="history" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Log</span>
                        </a>
                    </div>
                @else
                <div class="grid {{ $currentRole === 'technician' ? 'grid-cols-3' : 'grid-cols-5' }} items-center text-center">
                    <!-- 1. Beranda -->
                    <a
                        href="{{ Route::has('dashboard') ? route('dashboard') : url('/') }}"
                        wire:navigate
                        class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                        :class="path === '/dashboard' ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                    >
                        <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path === '/dashboard' ? 'bg-primary-50' : ''">
                            <i data-lucide="layout-dashboard" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[11px] leading-tight">Beranda</span>
                    </a>

                    @if($currentRole !== 'technician')
                        <!-- 2. Produk / Inventaris -->
                        <a
                            href="{{ Route::has('inventory.index') ? route('inventory.index') : '#' }}"
                            wire:navigate
                            class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                            :class="path.startsWith('/inventory') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                        >
                            <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/inventory') ? 'bg-primary-50' : ''">
                                <i data-lucide="cpu" class="w-5 h-5"></i>
                            </span>
                            <span class="text-[11px] leading-tight">Produk</span>
                        </a>
                    @endif

                    @if($currentRole !== 'technician' || in_array('orders', $technicianMenus ?? \App\Models\TechnicianProfile::DEFAULT_MENU_PERMISSIONS, true))
                    <!-- 3. Order (Center) -->
                    <a
                        href="{{ Route::has('orders.index') ? route('orders.index') : '#' }}"
                        wire:navigate
                        class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                        :class="path.startsWith('/orders') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                    >
                        <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/orders') ? 'bg-primary-50' : ''">
                            <i data-lucide="clipboard-list" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[11px] leading-tight">Order</span>
                    </a>

                    @endif
                    @if($currentRole !== 'technician')
                        @if($currentRole === 'owner')
                            <!-- 4. Kas / Keuangan (Owner) -->
                            <a
                                href="{{ Route::has('finances.index') ? route('finances.index') : '#' }}"
                                wire:navigate
                                class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                                :class="path.startsWith('/finances') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                            >
                                <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/finances') ? 'bg-primary-50' : ''">
                                    <i data-lucide="wallet" class="w-5 h-5"></i>
                                </span>
                                <span class="text-[11px] leading-tight">Kas</span>
                            </a>
                        @else
                            <!-- 4. Pelanggan (Admin) -->
                            <a
                                href="{{ Route::has('customers.index') ? route('customers.index') : '#' }}"
                                wire:navigate
                                class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                                :class="path.startsWith('/customers') ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                            >
                                <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path.startsWith('/customers') ? 'bg-primary-50' : ''">
                                    <i data-lucide="users" class="w-5 h-5"></i>
                                </span>
                                <span class="text-[11px] leading-tight">Pelanggan</span>
                            </a>
                        @endif
                    @endif

                    <!-- 5. Lainnya -->
                    <a
                        href="{{ Route::has('menu') ? route('menu') : '#' }}"
                        wire:navigate
                        class="flex flex-col items-center justify-center gap-0.5 py-0.5 min-h-[48px] transition-colors"
                        :class="path === '/menu' ? 'text-primary-600 font-semibold' : 'text-slate-400 hover:text-slate-600'"
                    >
                        <span class="flex items-center justify-center w-11 h-7 rounded-full transition-colors" :class="path === '/menu' ? 'bg-primary-50' : ''">
                            <i data-lucide="ellipsis" class="w-5 h-5"></i>
                        </span>
                        <span class="text-[11px] leading-tight">Lainnya</span>
                    </a>
                </div>
                @endif
            </nav>
        @endpersist
    </div>
</x-layouts.base>
