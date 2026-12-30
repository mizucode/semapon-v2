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
                                        <th class="py-3 px-5">No. Order</th>
                                        <th class="py-3 px-5">Pelanggan</th>
                                        <th class="py-3 px-5">Perangkat</th>
                                        @if($isTechnician)
                                            <th class="py-3 px-5">Keluhan</th>
                                        @endif
                                        <th class="py-3 px-5">Status</th>
                                        <th class="py-3 px-5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-slate-700">
                                    @foreach($recentOrders as $order)
                                        <tr wire:key="dash-order-{{ $order->id }}" class="hover:bg-slate-50/70 transition-colors">
                                            <td class="py-3.5 px-5 font-semibold text-slate-900 whitespace-nowrap">
                                                <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="hover:text-primary-600 transition-colors">
                                                    #{{ $order->order_number }}
                                                </a>
                                            </td>
                                            <td class="py-3.5 px-5 max-w-[160px] xl:max-w-[200px]">
                                                <div class="truncate font-medium text-slate-800" title="{{ $order->customer?->name }}">
                                                    {{ $order->customer?->name ? \Illuminate\Support\Str::limit($order->customer->name, 20) : '-' }}
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-5 text-slate-600 max-w-[160px] xl:max-w-[220px]">
                                                <div class="truncate">
                                                    {{ $order->device?->brand }} {{ $order->device?->model }}
                                                </div>
                                            </td>
                                            @if($isTechnician)
                                                <td class="py-3.5 px-5 text-slate-600 max-w-[200px] xl:max-w-[280px]">
                                                    <div class="truncate" title="{{ $order->complaints }}">
                                                        {{ $order->complaints ?: '-' }}
                                                    </div>
                                                </td>
                                            @endif
                                            <td class="py-3.5 px-5 whitespace-nowrap">
                                                <x-badge :status="$order->status" size="sm" />
                                            </td>
                                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                                <a
                                                    href="{{ route('orders.show', $order->id) }}"
                                                    wire:navigate
                                                    class="inline-flex items-center p-1.5 text-slate-400 hover:text-primary-600 hover:bg-primary-50 rounded-lg transition-colors"
                                                    title="Lihat Detail Order"
                                                    aria-label="Lihat Detail Order"
                                                >
                                                    <i data-lucide="eye" class="w-4 h-4"></i>
                                                </a>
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
                        <x-card wire:key="dash-order-mobile-{{ $order->id }}" rounded="rounded-lg">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                                    <span class="text-xs font-bold text-slate-900 truncate tabular-nums">#{{ $order->order_number }}</span>
                                    <x-badge :status="$order->status" size="sm" class="shrink-0" />
                                </div>

                                <div class="space-y-1 min-w-0">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $order->customer?->name ?? '-' }}</p>
                                    <p class="text-xs text-slate-600 flex items-center gap-1.5 min-w-0">
                                        <i data-lucide="smartphone" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                        <span class="truncate">{{ trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '')) ?: '-' }}</span>
                                    </p>
                                    @if($isTechnician && $order->complaints)
                                        <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed pt-0.5">{{ $order->complaints }}</p>
                                    @endif
                                </div>

                                <div class="pt-3 border-t border-slate-100">
                                    <x-button
                                        href="{{ route('orders.show', $order->id) }}"
                                        wire:navigate
                                        variant="primary"
                                        icon="eye"
                                        class="w-full"
                                    >
                                        Detail Order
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
                        <div class="grid grid-cols-1 {{ $isOwner ? 'sm:grid-cols-2 lg:grid-cols-1' : '' }} gap-2">
                            <x-button href="{{ route('inventory.index') }}" wire:navigate variant="outline" icon="package" class="w-full">
                                Kelola Produk
                            </x-button>
                            @if($isOwner)
                                <x-button href="{{ route('finances.index') }}" wire:navigate variant="outline" icon="wallet" class="w-full">
                                    Keuangan
                                </x-button>
                            @endif
                        </div>
                    </div>
                </div>
            </x-card>
        @endif
    </div>
</div>
