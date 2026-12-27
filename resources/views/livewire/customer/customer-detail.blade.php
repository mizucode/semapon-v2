<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">{{ $customer->name }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Terdaftar sejak {{ $customer->created_at->format('d M Y') }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                href="{{ route('customers.index') }}"
                variant="outline"
                icon="arrow-left"
            >
                Kembali
            </x-button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 tabular-nums">
        <x-stat-card
            label="Total Unit Diservis"
            :value="$customer->total_orders_count . ' Kali'"
            icon="wrench"
        />
        <x-stat-card
            label="Total Pengeluaran Servis"
            :value="'Rp ' . number_format($customer->total_spent, 0, ',', '.')"
            icon="wallet"
        />
        <x-stat-card
            label="Perangkat Terdaftar"
            :value="$customer->devices->count() . ' Unit'"
            icon="smartphone"
        />
    </div>

    <!-- Customer Profile -->
    <x-card title="Informasi Kontak & Alamat">
        <div class="space-y-4 text-sm">
            <div>
                <span class="text-xs font-medium text-slate-500 block mb-1">Nomor WhatsApp</span>
                <x-tooltip text="Kirim pesan WhatsApp" class="inline-block">
                    <a
                        href="https://wa.me/{{ $customer->formatted_phone }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 font-medium text-slate-900 hover:text-emerald-600 tabular-nums transition-colors"
                    >
                        <x-whatsapp-icon class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>{{ $customer->phone }}</span>
                    </a>
                </x-tooltip>
            </div>

            <div>
                <span class="text-xs font-medium text-slate-500 block mb-1">Email</span>
                <p class="text-slate-900 break-all">{{ $customer->email ?: '-' }}</p>
            </div>

            <div>
                <span class="text-xs font-medium text-slate-500 block mb-1">Alamat</span>
                <p class="text-slate-900 leading-relaxed">{{ $customer->address ?: '-' }}</p>
            </div>
        </div>
    </x-card>

    <!-- Service History -->
    <x-card title="Riwayat Servis Pelanggan">
        @if($serviceOrders->isEmpty())
            <x-empty-state
                icon="clipboard-list"
                title="Belum ada riwayat servis"
                description="Pelanggan ini belum memiliki riwayat transaksi servis."
            />
        @else
            <!-- Desktop Table -->
            <div class="hidden sm:block -mx-5 -my-5 overflow-x-auto">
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
                                    <a href="{{ route('orders.show', $order->id) }}" class="font-semibold text-slate-900 hover:text-primary-600 transition-colors block">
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

            <!-- Mobile Cards -->
            <div class="sm:hidden space-y-3">
                @foreach($serviceOrders as $order)
                    <x-card wire:key="customer-order-card-{{ $order->id }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('orders.show', $order->id) }}" class="text-sm font-semibold text-slate-900 hover:text-primary-600 block">
                                    {{ $order->order_number }}
                                </a>
                                <span class="text-xs text-slate-400 block mt-0.5 tabular-nums">
                                    {{ $order->created_at->format('d/m/Y H:i') }}
                                </span>
                            </div>
                            <x-status-badge :status="$order->status" size="sm" />
                        </div>

                        <div class="mt-2.5 space-y-1 text-xs text-slate-600">
                            <div class="font-medium text-slate-800">{{ $order->device?->device_name ?: '-' }}</div>
                            @if($order->complaints)
                                <p class="text-slate-500 line-clamp-1">{{ $order->complaints }}</p>
                            @endif
                        </div>

                        <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between text-xs tabular-nums">
                            <span class="text-slate-400">{{ $order->technician?->name ?: 'Belum ditugaskan' }}</span>
                            <span class="font-semibold text-slate-900">
                                @if($order->total_cost > 0)
                                    Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                @elseif($order->estimated_cost > 0)
                                    Est. Rp {{ number_format($order->estimated_cost, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </span>
                        </div>

                        <div class="mt-3 pt-3 border-t border-slate-100">
                            <x-button
                                href="{{ route('orders.show', $order->id) }}"
                                variant="primary"
                                icon="eye"
                                class="w-full"
                            >
                                Detail
                            </x-button>
                        </div>
                    </x-card>
                @endforeach
            </div>

            @if($serviceOrders->hasPages())
                <div class="mt-4">
                    {{ $serviceOrders->links() }}
                </div>
            @endif
        @endif
    </x-card>
</div>
