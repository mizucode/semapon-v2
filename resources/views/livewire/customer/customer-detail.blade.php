<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
    <!-- Header -->
    <div class="flex items-start sm:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-2.5 min-w-0">
            <a
                href="{{ route('customers.index') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0 mt-0.5 sm:mt-0"
                aria-label="Kembali ke Data Pelanggan"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <div class="min-w-0">
                <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">{{ $customer->name }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Terdaftar sejak {{ $customer->created_at->format('d M Y') }}</p>
            </div>
        </div>
        <div class="hidden lg:flex items-center gap-2.5 shrink-0">
            <x-button
                href="{{ route('customers.index') }}"
                wire:navigate
                variant="outline"
                icon="arrow-left"
            >
                Kembali
            </x-button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-5 tabular-nums">
        <x-stat-card
            label="Total Unit Diservis"
            :value="$customer->total_orders_count . ' Kali'"
            icon="wrench"
        />
        <x-stat-card
            label="Total Pengeluaran Servis"
            :value="'Rp ' . number_format($customer->total_spent, 0, ',', '.')"
            icon="wallet"
            class="col-span-2 sm:col-span-1 order-last sm:order-none"
        />
        <x-stat-card
            label="Perangkat Terdaftar"
            :value="$customer->devices->count() . ' Unit'"
            icon="smartphone"
        />
    </div>

    <!-- Customer Profile -->
    <x-card title="Informasi Kontak & Alamat">
        <div class="divide-y divide-slate-100 text-sm">
            <div class="pb-3.5 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="text-xs font-medium text-slate-500 block mb-1">Nomor WhatsApp</span>
                    <span class="font-medium text-slate-900 tabular-nums block truncate">{{ $customer->phone }}</span>
                </div>
                @if($customer->formatted_phone)
                    <a
                        href="https://wa.me/{{ $customer->formatted_phone }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center justify-center gap-1.5 h-9 px-3 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/80 rounded-lg active:translate-y-px transition-all shrink-0"
                    >
                        <x-whatsapp-icon class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>Chat WA</span>
                    </a>
                @endif
            </div>

            <div class="py-3.5">
                <span class="text-xs font-medium text-slate-500 block mb-1">Email</span>
                <p class="text-slate-900 break-all">{{ $customer->email ?: '-' }}</p>
            </div>

            <div class="pt-3.5">
                <span class="text-xs font-medium text-slate-500 block mb-1">Alamat</span>
                <p class="text-slate-900 leading-relaxed">{{ $customer->address ?: '-' }}</p>
            </div>
        </div>
    </x-card>

    <!-- Service History -->
    @if($serviceOrders->isEmpty())
        <x-card title="Riwayat Servis Pelanggan">
            <x-empty-state
                icon="clipboard-list"
                title="Belum ada riwayat servis"
                description="Pelanggan ini belum memiliki riwayat transaksi servis."
            />
        </x-card>
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block">
            <x-card title="Riwayat Servis Pelanggan">
                <div class="-mx-5 -my-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                            <tr>
                                <th class="py-3 px-5">No. Nota & Tanggal</th>
                                <th class="py-3 px-5">Perangkat</th>
                                <th class="py-3 px-5">Keluhan</th>
                                <th class="py-3 px-5">Teknisi</th>
                                <th class="py-3 px-5 text-right">Biaya</th>
                                <th class="py-3 px-5">Status</th>
                                <th class="py-3 px-5 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach($serviceOrders as $order)
                                <tr wire:key="customer-order-row-{{ $order->id }}" class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="font-semibold text-slate-900 hover:text-primary-600 transition-colors block">
                                            {{ $order->order_number }}
                                        </a>
                                        <span class="text-xs text-slate-400 font-normal block mt-0.5">
                                            {{ $order->created_at->format('d/m/Y H:i') }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-slate-800">
                                        {{ $order->device?->device_name ?: '-' }}
                                    </td>
                                    <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                        @if($order->complaints)
                                            <x-tooltip :text="$order->complaints" class="max-w-[200px] lg:max-w-[260px]">
                                                <span class="truncate block cursor-help">{{ $order->complaints }}</span>
                                            </x-tooltip>
                                        @else
                                            <span>-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap font-normal text-slate-600">
                                        {{ $order->technician?->name ?: 'Belum ditugaskan' }}
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-right font-semibold text-slate-900">
                                        @if($order->total_cost > 0)
                                            Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                        @elseif($order->estimated_cost > 0)
                                            <span class="text-slate-500 font-normal">Est. Rp {{ number_format($order->estimated_cost, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-slate-400 font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <x-status-badge :status="$order->status" />
                                    </td>
                                    <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                        <x-button
                                            href="{{ route('orders.show', $order->id) }}"
                                            wire:navigate
                                            variant="primary"
                                            size="sm"
                                            icon="eye"
                                        >
                                            Detail
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($serviceOrders->hasPages())
                    <div class="mt-5 pt-4 border-t border-slate-100">
                        {{ $serviceOrders->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Mobile Cards (standalone, no nested card padding) -->
        <div class="sm:hidden space-y-3">
            <div class="flex items-center justify-between gap-2 px-0.5">
                <h2 class="text-sm font-bold text-slate-800">Riwayat Servis Pelanggan</h2>
                <span class="text-xs font-medium text-slate-500 tabular-nums">{{ $serviceOrders->total() }} transaksi</span>
            </div>

            @foreach($serviceOrders as $order)
                <x-card wire:key="customer-order-card-{{ $order->id }}">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-slate-100">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="text-sm font-bold text-slate-900 hover:text-primary-600 truncate block">
                                    {{ $order->order_number }}
                                </a>
                                <span class="text-xs text-slate-400 block mt-0.5 tabular-nums">
                                    {{ $order->created_at->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            <x-status-badge :status="$order->status" size="sm" class="shrink-0" />
                        </div>

                        <div class="space-y-1 text-xs text-slate-600">
                            <div class="font-semibold text-slate-800">{{ $order->device?->device_name ?: '-' }}</div>
                            @if($order->complaints)
                                <p class="text-slate-500 line-clamp-2 break-words leading-relaxed">{{ $order->complaints }}</p>
                            @endif
                        </div>

                        <div class="pt-2.5 border-t border-slate-100 flex items-center justify-between gap-2 text-xs tabular-nums">
                            <span class="inline-flex items-center gap-1 text-slate-500 truncate min-w-0">
                                <i data-lucide="wrench" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="truncate">{{ $order->technician?->name ?: 'Belum ditugaskan' }}</span>
                            </span>
                            <span class="text-sm font-bold text-slate-900 whitespace-nowrap shrink-0">
                                @if($order->total_cost > 0)
                                    Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                @elseif($order->estimated_cost > 0)
                                    <span class="text-xs font-medium text-slate-500">Est. Rp {{ number_format($order->estimated_cost, 0, ',', '.') }}</span>
                                @else
                                    -
                                @endif
                            </span>
                        </div>

                        <div class="pt-2.5 border-t border-slate-100">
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

            @if($serviceOrders->hasPages())
                <div class="pt-1">
                    {{ $serviceOrders->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
