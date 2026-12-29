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
            <div class="flex items-center gap-2.5 shrink-0">
                @if($isTechnician)
                    <x-button href="{{ route('orders.index') }}" wire:navigate icon="clipboard-list" class="w-full sm:w-auto">
                        Lihat Tugas Servis
                    </x-button>
                @else
                    <x-button href="{{ route('orders.create') }}" wire:navigate icon="plus-circle" class="w-full sm:w-auto">
                        Order Servis Baru
                    </x-button>
                @endif
            </div>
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
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
            <x-stat-card
                label="Tugas Aktif"
                :value="number_format($activeOrdersCount)"
                icon="wrench"
                description="unit sedang Anda tangani"
                rounded="rounded-lg"
            />

            @if(!$hasCommission)
                <x-stat-card
                    label="Perlu Tindakan"
                    :value="number_format($waitingActionCount)"
                    icon="clipboard-check"
                    description="diagnosa / konfirmasi / part"
                    rounded="rounded-lg"
                />
            @endif

            <x-stat-card
                label="Siap Diambil"
                :value="number_format($readyOrdersCount)"
                icon="package-check"
                description="selesai diuji & siap serah"
                rounded="rounded-lg"
            />

            <x-stat-card
                label="Selesai Hari Ini"
                :value="number_format($completedTodayCount)"
                icon="check-circle-2"
                :description="number_format($completedMonthCount) . ' unit tuntas bulan ini'"
                rounded="rounded-lg"
            />

            @if($hasCommission)
                <x-stat-card
                    label="Pendapatan Komisi"
                    :value="'Rp ' . number_format($commissionToday, 0, ',', '.')"
                    valueClass="text-emerald-600 text-lg! sm:text-3xl!"
                    icon="coins"
                    :description="'Rp ' . number_format($commissionMonth, 0, ',', '.') . ' bulan ini (order selesai)'"
                    rounded="rounded-lg"
                />
            @endif
        </div>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 tabular-nums">
            <x-stat-card
                label="Sedang Dikerjakan"
                :value="number_format($activeOrdersCount)"
                icon="wrench"
                description="unit dalam antrean/servis"
                rounded="rounded-lg"
            />

            <x-stat-card
                label="Siap Diambil"
                :value="number_format($readyOrdersCount)"
                icon="package-check"
                description="menunggu konfirmasi pelanggan"
                rounded="rounded-lg"
            />

            <x-stat-card
                label="Selesai Hari Ini"
                :value="number_format($completedTodayCount)"
                icon="check-circle-2"
                description="unit tuntas diserahkan"
                rounded="rounded-lg"
            />

            <x-stat-card
                label="Pendapatan Hari Ini"
                :value="'Rp ' . number_format($revenueToday, 0, ',', '.')"
                valueClass="text-emerald-600 text-lg! sm:text-3xl!"
                icon="wallet"
                :description="'dari ' . number_format($completedTodayCount) . ' servis selesai hari ini'"
                rounded="rounded-lg"
            />
        </div>
    @endif

    <!-- Content Grid: Recent Orders & Inventory Alert -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
        <!-- Recent / Assigned Orders -->
        <x-card
            :title="$isTechnician ? 'Tugas Servis Saya' : 'Order Servis Terbaru'"
            :subtitle="$isTechnician ? 'Unit servis yang ditugaskan kepada Anda beserta progres pengerjaannya.' : 'Unit servis yang baru masuk atau diperbarui.'"
            rounded="rounded-lg"
            class="{{ $isTechnician ? 'lg:col-span-3' : 'lg:col-span-2' }}"
        >
            <x-slot:action>
                <x-button
                    href="{{ route('orders.index') }}"
                    variant="ghost"
                    size="sm"
                    iconRight="chevron-right"
                    class="text-primary-600 hover:text-primary-700"
                >
                    {{ $isTechnician ? 'Semua Tugas' : 'Semua Order' }}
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
                <!-- Desktop Table -->
                <div class="hidden sm:block -mx-5 -my-5 overflow-x-auto">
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

                <!-- Mobile List -->
                <div class="sm:hidden -mx-5 -my-5 divide-y divide-slate-100">
                    @foreach($recentOrders as $order)
                        <a
                            wire:key="dash-order-mobile-{{ $order->id }}"
                            href="{{ route('orders.show', $order->id) }}"
                            wire:navigate
                            class="block p-4 hover:bg-slate-50 active:bg-slate-100 transition-colors"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate">#{{ $order->order_number }}</span>
                                <x-badge :status="$order->status" size="sm" class="shrink-0" />
                            </div>
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs">
                                <span class="font-medium text-slate-800 truncate">{{ $order->customer?->name ?? '-' }}</span>
                                <span class="text-slate-500 truncate shrink-0 max-w-[48%]">{{ trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '')) ?: '-' }}</span>
                            </div>
                            @if($isTechnician && $order->complaints)
                                <p class="mt-1 text-xs text-slate-500 line-clamp-1">{{ $order->complaints }}</p>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif
        </x-card>

        @if(!$isTechnician)
            <!-- Inventory Alerts & Quick Navigation -->
            <x-card
                title="Peringatan Stok"
                subtitle="Barang perlu segera di-restock."
                rounded="rounded-lg"
            >
                <x-slot:action>
                    <x-button
                        href="{{ route('inventory.index') }}"
                        variant="ghost"
                        size="sm"
                        class="text-primary-600 hover:text-primary-700"
                    >
                        Lihat Stok
                    </x-button>
                </x-slot:action>

                <div class="space-y-4">
                    <div class="space-y-2.5 tabular-nums">
                        @forelse($lowStockProducts as $prod)
                            <div wire:key="dash-stock-{{ $prod->id }}" class="flex items-center justify-between p-3 rounded-lg bg-slate-50 border border-slate-100">
                                <div class="min-w-0 pr-2">
                                    <p class="text-xs font-semibold text-slate-900 truncate">{{ $prod->name }}</p>
                                    <p class="text-2xs text-slate-400">SKU: {{ $prod->sku ?? '-' }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-xs font-bold text-rose-600">{{ $prod->stock }}</span>
                                    <span class="text-2xs text-slate-400">/ min {{ $prod->min_stock }}</span>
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
                    <div class="pt-4 border-t border-slate-100 space-y-2">
                        <p class="text-xs font-semibold text-slate-700">Akses Cepat</p>
                        <div class="grid {{ $isOwner ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                            <x-button href="{{ route('inventory.index') }}" variant="outline" size="sm" icon="package" class="justify-start font-medium text-slate-700">
                                Kelola Produk
                            </x-button>
                            @if($isOwner)
                                <x-button href="{{ route('finances.index') }}" variant="outline" size="sm" icon="wallet" class="justify-start font-medium text-slate-700">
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
