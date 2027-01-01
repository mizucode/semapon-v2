@php
    $hour = now()->hour;
    $greeting = match (true) {
        $hour >= 4 && $hour < 11 => 'Selamat Pagi',
        $hour >= 11 && $hour < 15 => 'Selamat Siang',
        $hour >= 15 && $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
@endphp

<div class="space-y-4 sm:space-y-6">
    <x-plan-usage />
    <!-- Welcome Header & Quick Actions -->
    <x-card rounded="rounded-lg">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5 sm:gap-4">
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500">{{ $greeting }},</p>
                <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight mt-0.5 truncate">{{ auth()->user()->name }}</h1>
                @if($isTechnician)
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Daftar antrean dan progres unit servis yang ditugaskan kepada Anda di <span class="font-semibold text-primary-600">{{ $store?->name }}</span>.</p>
                @else
                    <p class="text-xs sm:text-sm text-slate-500 mt-1 leading-relaxed">Ringkasan operasional dan servis <span class="font-semibold text-primary-600">{{ $store?->name }}</span> hari ini.</p>
                @endif
            </div>
            @if($isTechnician)
                <div class="flex items-center gap-2.5 shrink-0">
                    <x-button href="{{ route('orders.index') }}" wire:navigate icon="clipboard-list" class="w-full sm:w-auto">
                        Lihat Tugas Servis
                    </x-button>
                </div>
            @else
                <x-button wire:click="startOrder" loading="startOrder" :icon="$canAdd ? 'plus' : 'lock'" class="w-full sm:w-auto">
                    Tambah Servis
                </x-button>
            @endif
        </div>
    </x-card>

    <!-- Alert Banners -->
    @if($overdueOrdersCount > 0 || (!$isTechnician && $lowStockCount > 0))
        <div class="grid grid-cols-1 {{ !$isTechnician && $overdueOrdersCount > 0 && $lowStockCount > 0 ? 'md:grid-cols-2' : '' }} gap-3 sm:gap-4">
            @if($overdueOrdersCount > 0)
                <x-alert
                    variant="danger"
                    icon="alert-triangle"
                    actionLabel="Lihat"
                    actionUrl="{{ route('orders.index') }}"
                    rounded="rounded-lg"
                >
                    @if($isTechnician)
                        Terdapat <strong>{{ $overdueOrdersCount }}</strong> tugas servis Anda yang melewati estimasi selesai.
                    @else
                        Terdapat <strong>{{ $overdueOrdersCount }}</strong> order servis yang melewati estimasi selesai.
                    @endif
                </x-alert>
            @endif

            @if(!$isTechnician && $lowStockCount > 0)
                <x-alert
                    variant="warning"
                    icon="package-x"
                    actionLabel="Restock"
                    actionUrl="{{ route('inventory.index') }}"
                    rounded="rounded-lg"
                >
                    Terdapat <strong>{{ $lowStockCount }}</strong> sparepart/produk dengan stok di bawah batas minimal.
                </x-alert>
            @endif
        </div>
    @endif

    <!-- KPI Metric Cards -->
    @if($isTechnician)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 tabular-nums">
            <x-stat-card
                label="Tugas Aktif"
                :value="number_format($activeOrdersCount)"
                icon="wrench"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            @if(!$hasCommission)
                <x-stat-card
                    label="Perlu Tindakan"
                    :value="number_format($waitingActionCount)"
                    icon="clipboard-check"
                    rounded="rounded-lg"
                    class="p-3.5! sm:p-6!"
                />
            @endif

            <x-stat-card
                label="Siap Diambil"
                :value="number_format($readyOrdersCount)"
                icon="package-check"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            <x-stat-card
                label="Selesai Hari Ini"
                :value="number_format($completedTodayCount)"
                icon="check-circle-2"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            @if($hasCommission)
                <x-stat-card
                    label="Pendapatan Komisi"
                    :value="'Rp ' . number_format($commissionToday, 0, ',', '.')"
                    valueClass="text-emerald-600 text-base! sm:text-2xl! xl:text-3xl! whitespace-nowrap"
                    icon="coins"
                    rounded="rounded-lg"
                    class="p-3.5! sm:p-6!"
                />
            @endif
        </div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4 tabular-nums">
            <x-stat-card
                label="Sedang Dikerjakan"
                :value="number_format($activeOrdersCount)"
                icon="wrench"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            <x-stat-card
                label="Siap Diambil"
                :value="number_format($readyOrdersCount)"
                icon="package-check"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            <x-stat-card
                label="Selesai Hari Ini"
                :value="number_format($completedTodayCount)"
                icon="check-circle-2"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />

            <x-stat-card
                label="Pendapatan Hari Ini"
                :value="'Rp ' . number_format($revenueToday, 0, ',', '.')"
                valueClass="text-emerald-600 text-base! sm:text-2xl! xl:text-3xl! whitespace-nowrap"
                icon="wallet"
                rounded="rounded-lg"
                class="p-3.5! sm:p-6!"
            />
        </div>
    @endif

    <!-- Content Grid: Recent Orders & Inventory Alert -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Recent / Assigned Orders -->
        <div class="{{ $isTechnician ? 'lg:col-span-3' : 'lg:col-span-2' }}">
            <!-- Desktop Table Card -->
            <div class="hidden sm:block">
                <x-card
                    :title="$isTechnician ? 'Tugas Servis Saya' : 'Order Servis Terbaru'"
                    rounded="rounded-lg"
                >
                    <x-slot:action>
                        <x-button
                            href="{{ route('orders.index') }}"
                            wire:navigate
                            variant="ghost"
                            size="sm"
                            iconRight="chevron-right"
                            class="text-primary-600 hover:text-primary-700 px-2!"
                        >
                            Semua
                        </x-button>
                    </x-slot:action>

                    @if($recentOrders->isEmpty())
                        <x-empty-state
                            icon="clipboard-list"
                            :title="$isTechnician ? 'Belum ada tugas servis' : 'Belum ada order servis'"
                            :description="$isTechnician ? 'Belum ada tugas servis yang ditugaskan kepada Anda.' : 'Belum ada order servis yang tercatat.'"
                            rounded="rounded-lg"
                            class="my-0"
                        />
                    @else
                        <div class="-mx-5 -my-5 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                                    <tr>
                                        <th class="py-3 px-5">Nota & Tanggal</th>
                                        <th class="py-3 px-5">Pelanggan & Unit</th>
                                        <th class="py-3 px-5">Status</th>
                                        <th class="py-3 px-5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @foreach($recentOrders as $order)
                                        <tr wire:key="dash-order-{{ $order->id }}" class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-3 px-5 whitespace-nowrap">
                                                <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="font-bold text-slate-900 hover:text-primary-600 block transition-colors">
                                                    {{ $order->order_number }}
                                                </a>
                                                <span class="text-xs text-slate-400 block font-normal mt-0.5">{{ $order->created_at?->format('d/m/Y H:i') ?? '-' }}</span>
                                            </td>
                                            <td class="py-3 px-5 max-w-[220px] xl:max-w-xs">
                                                <div class="flex items-center gap-1.5 min-w-0">
                                                    <span class="font-semibold text-slate-800 truncate" title="{{ $order->customer?->name }}">
                                                        {{ $order->customer?->name ? \Illuminate\Support\Str::limit($order->customer->name, 20) : '-' }}
                                                    </span>
                                                </div>
                                                <div class="text-xs text-slate-600 mt-0.5 truncate">
                                                    <span class="font-medium text-slate-700">{{ trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '')) ?: '-' }}</span>
                                                </div>
                                            </td>
                                            <td class="py-3 px-5 whitespace-nowrap">
                                                <x-status-dot :status="$order->status" />
                                            </td>
                                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-2">
                                                    @if($order->customer?->phone)
                                                        <x-tooltip text="Chat WhatsApp {{ $order->customer->name }}" class="shrink-0">
                                                            <a href="https://wa.me/{{ $order->customer->formatted_phone }}" target="_blank"
                                                                rel="noopener noreferrer"
                                                                class="inline-flex shrink-0 items-center justify-center w-8 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs transition-all active:translate-y-px cursor-pointer"
                                                                aria-label="Chat WhatsApp {{ $order->customer->name }}">
                                                                <x-whatsapp-icon class="w-4 h-4 shrink-0" />
                                                            </a>
                                                        </x-tooltip>
                                                    @endif
                                                    <x-tooltip text="Kelola Order" class="shrink-0">
                                                        <a href="{{ route('orders.show', $order->id) }}"
                                                            wire:navigate
                                                            class="inline-flex shrink-0 items-center justify-center w-8 h-8 rounded-lg text-white bg-primary-600 hover:bg-primary-700 transition-all active:translate-y-px shadow-xs cursor-pointer"
                                                            aria-label="Kelola Order">
                                                            <i data-lucide="eye" class="w-4 h-4"></i>
                                                        </a>
                                                    </x-tooltip>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-card>
            </div>

            <!-- Mobile Standalone Cards -->
            <div class="sm:hidden space-y-3">
                <div class="flex items-center justify-between gap-2 px-0.5">
                    <h2 class="text-sm font-bold text-slate-900">{{ $isTechnician ? 'Tugas Servis Saya' : 'Order Servis Terbaru' }}</h2>
                    <x-button
                        href="{{ route('orders.index') }}"
                        wire:navigate
                        variant="ghost"
                        size="sm"
                        iconRight="chevron-right"
                        class="text-primary-600 hover:text-primary-700 px-2!"
                    >
                        Semua
                    </x-button>
                </div>

                @if($recentOrders->isEmpty())
                    <x-empty-state
                        icon="clipboard-list"
                        :title="$isTechnician ? 'Belum ada tugas servis' : 'Belum ada order servis'"
                        :description="$isTechnician ? 'Belum ada tugas servis yang ditugaskan kepada Anda.' : 'Belum ada order servis yang tercatat.'"
                        rounded="rounded-lg"
                    />
                @else
                    @foreach($recentOrders as $order)
                        <x-card wire:key="dash-order-mobile-{{ $order->id }}">
                            <div class="space-y-3.5">
                                <!-- 1. Header: Order Number + Dot Status -->
                                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                                    <span class="text-xs font-bold text-slate-900 truncate tabular-nums">
                                        {{ $order->order_number }}
                                    </span>
                                    <x-status-dot :status="$order->status" class="shrink-0" />
                                </div>

                                <!-- 2. Customer (Primary Title) & Device -->
                                <div class="space-y-1 min-w-0">
                                    <h3 class="text-[15px] font-bold text-slate-900 leading-snug truncate">
                                        {{ $order->customer?->name ?? '-' }}
                                    </h3>
                                    <p class="text-xs font-medium text-slate-600 truncate">
                                        {{ trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '')) ?: '-' }}
                                    </p>
                                </div>

                                <!-- 3. Complaints -->
                                <p class="text-xs text-slate-600 line-clamp-2 break-words leading-relaxed">
                                    <span class="font-medium text-slate-700">Keluhan:</span>
                                    <span>{{ $order->complaints ?: '-' }}</span>
                                </p>

                                <!-- 4. Action Buttons -->
                                <div class="pt-3.5 border-t border-slate-100 grid {{ $order->customer?->phone ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                                    @if($order->customer?->phone)
                                        <x-button
                                            href="https://wa.me/{{ $order->customer->formatted_phone }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            variant="success"
                                            icon="whatsapp"
                                            aria-label="Chat WhatsApp {{ $order->customer->name }}"
                                            class="w-full px-3! whitespace-nowrap"
                                        >
                                            WhatsApp
                                        </x-button>
                                    @endif
                                    <x-button
                                        href="{{ route('orders.show', $order->id) }}"
                                        wire:navigate
                                        variant="primary"
                                        iconRight="chevron-right"
                                        class="w-full px-3! whitespace-nowrap"
                                    >
                                        Kelola Servis
                                    </x-button>
                                </div>
                            </div>
                        </x-card>
                    @endforeach
                @endif
            </div>
        </div>

        @if(!$isTechnician)
            <!-- Inventory Alerts & Quick Navigation -->
            <x-card
                title="Peringatan Stok"
                rounded="rounded-lg"
            >
                <x-slot:action>
                    <x-button
                        href="{{ route('inventory.index') }}"
                        wire:navigate
                        variant="ghost"
                        size="sm"
                        iconRight="chevron-right"
                        class="text-primary-600 hover:text-primary-700 px-2!"
                    >
                        Lihat Stok
                    </x-button>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="space-y-2 tabular-nums">
                        @forelse($lowStockProducts as $prod)
                            <div wire:key="dash-stock-{{ $prod->id }}" class="flex items-center justify-between gap-2 p-3 rounded-lg bg-slate-50 border border-slate-100">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-900 truncate">{{ $prod->name }}</p>
                                    <p class="text-[11px] text-slate-400 truncate">SKU: {{ $prod->sku ?? '-' }}</p>
                                </div>
                                <div class="text-right shrink-0 whitespace-nowrap">
                                    <span class="text-xs font-bold text-rose-600">{{ $prod->stock }}</span>
                                    <span class="text-[11px] text-slate-400">/ min {{ $prod->min_stock }}</span>
                                </div>
                            </div>
                        @empty
                            <x-empty-state
                                icon="package-check"
                                title="Stok Aman"
                                description="Semua sparepart dan produk di atas batas minimum."
                                rounded="rounded-lg"
                                class="py-6 my-0"
                            />
                        @endforelse
                    </div>

                    <!-- Quick Navigation -->
                    @php
                        $isOwner = app(\App\Services\TenantContext::class)->isOwner();
                    @endphp
                    <div class="pt-3.5 border-t border-slate-100 space-y-2">
                        <p class="text-xs font-semibold text-slate-700">Akses Cepat</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2">
                            <x-button href="{{ route('orders.index') }}" wire:navigate variant="outline" icon="clipboard-list" class="w-full">
                                Orderan Servis
                            </x-button>
                            <x-button href="{{ route('inventory.index') }}" wire:navigate variant="outline" icon="cpu" class="w-full">
                                Kelola Produk
                            </x-button>
                            @if($isOwner)
                                <x-button href="{{ route('finances.index') }}" wire:navigate variant="outline" icon="wallet" class="w-full">
                                    Ringkasan Kas
                                </x-button>
                                <x-button href="{{ route('settings.store') }}" wire:navigate variant="outline" icon="settings" class="w-full">
                                    Pengaturan Toko
                                </x-button>
                            @endif
                            <x-button href="{{ route('profile') }}" wire:navigate variant="outline" icon="user-circle" class="w-full">
                                Profil & Keamanan
                            </x-button>
                        </div>
                    </div>
                </div>
            </x-card>
        @endif
    </div>
</div>
