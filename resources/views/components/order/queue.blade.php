@props(['orders', 'interactive' => false])

@if ($interactive)
    <svg class="absolute w-0 h-0" aria-hidden="true">
        <defs><x-whatsapp-icon id="orders-whatsapp" class="w-full h-full" /></defs>
    </svg>
@endif
<!-- Desktop Table -->
<x-tooltip delegated class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
            <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                <tr>
                    <th class="py-3 px-5">Nota & Tanggal</th>
                    <th class="py-3 px-5">Pelanggan & Unit</th>
                    <th class="py-3 px-5">Keluhan & Teknisi</th>
                    <th class="py-3 px-5">Status</th>
                    @if ($interactive)
                        <th class="py-3 px-5 text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                @foreach($orders as $order)
                    <tr @if ($interactive) wire:key="order-row-{{ $order->id }}" @else x-show="matches({{ $loop->index }})" @endif class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-3 px-5 whitespace-nowrap">
                            @if ($interactive)
                                <a href="{{ route('orders.show', $order->id) }}"
                                    class="font-bold text-slate-900 hover:text-primary-600 block">
                                    {{ $order->order_number }}
                                </a>
                            @else
                                <span class="block font-bold text-slate-900">{{ $order->order_number }}</span>
                            @endif
                            <span
                                class="text-xs text-slate-400 block font-normal mt-0.5">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                        </td>
                        <td class="py-3 px-5 max-w-[220px] lg:max-w-[260px] xl:max-w-xs">
                            <div class="flex items-center gap-1.5 min-w-0">
                                @if (mb_strlen($order->customer->name) > 16)
                                    <div data-tooltip="{{ $order->customer->name }}" class="min-w-0">
                                        <span
                                            class="font-semibold text-slate-800 truncate block">{{ \Illuminate\Support\Str::limit($order->customer->name, 16) }}</span>
                                    </div>
                                @else
                                    <span class="font-semibold text-slate-800 truncate">{{ $order->customer->name }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-slate-600 mt-0.5 truncate">
                                <span class="font-medium text-slate-700">{{ $order->device?->brand }}
                                    {{ $order->device?->model }}</span>
                            </div>
                        </td>
                        <td class="py-3 px-5 max-w-[180px] lg:max-w-[220px] xl:max-w-xs">
                            <div @if($order->complaints) data-tooltip="{{ $order->complaints }}" @endif>
                                <p class="text-xs text-slate-700 truncate">
                                    {{ $order->complaints ?: '-' }}
                                </p>
                            </div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                @if($order->technician)
                                    <span class="truncate block">{{ $order->technician->name }}</span>
                                @else
                                    <span class="text-slate-400">Belum ditugaskan</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <x-status-dot :status="$order->status" />
                        </td>
                        @if ($interactive)
                            <td class="py-3 px-5 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-2">
                                    @if($order->customer->phone)
                                        <a href="https://wa.me/{{ $order->customer->formatted_phone }}" target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex shrink-0 items-center justify-center h-8 px-3 gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-all active:translate-y-px cursor-pointer"
                                            title="Chat WhatsApp {{ $order->customer->name }}"
                                            aria-label="Chat WhatsApp {{ $order->customer->name }}">
                                            <svg class="w-3.5 h-3.5 shrink-0" aria-hidden="true"><use href="#orders-whatsapp"/></svg>
                                            <span>Hubungi</span>
                                        </a>
                                    @endif
                                    <a href="{{ route('orders.show', $order->id) }}"
                                        class="inline-flex shrink-0 items-center justify-center h-8 px-3 gap-1 text-xs font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-all active:translate-y-px shadow-xs cursor-pointer"
                                        title="Buka Lembar Kerja & Update Status">
                                        <span>Kelola</span>
                                        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                    </a>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-tooltip>

<!-- Mobile Cards List -->
<div class="sm:hidden space-y-3">
    @foreach($orders as $order)
        <x-card :wire:key="$interactive ? 'order-card-'.$order->id : null" :x-show="$interactive ? null : 'matches('.$loop->index.')'">
            <div class="space-y-3.5">
                <!-- 1. Header: Order Number + Dot Status -->
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <span class="text-xs font-bold text-slate-900 truncate">
                        {{ $order->order_number }}
                    </span>
                    <x-status-dot :status="$order->status" />
                </div>

                <!-- 2. Customer (Primary Title) & Device -->
                <div class="space-y-1 min-w-0">
                    <h3 class="text-[15px] font-bold text-slate-900 leading-snug truncate">
                        {{ $order->customer->name }}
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

                @if ($interactive)
                    <!-- 4. Action Buttons -->
                    <div
                        class="pt-3.5 border-t border-slate-100 grid {{ $order->customer->phone ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                        @if($order->customer->phone)
                            <x-button
                                href="https://wa.me/{{ $order->customer->formatted_phone }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                variant="success"
                                aria-label="Chat WhatsApp {{ $order->customer->name }}"
                                class="w-full px-3! whitespace-nowrap"
                            >
                                <svg class="inline w-4 h-4 mr-1" aria-hidden="true"><use href="#orders-whatsapp"/></svg> WhatsApp
                            </x-button>
                        @endif
                        <x-button href="{{ route('orders.show', $order->id) }}" wire:navigate variant="primary"
                            iconRight="chevron-right" class="w-full px-3! whitespace-nowrap">
                            Kelola Servis
                        </x-button>
                    </div>
                @endif
            </div>
        </x-card>
    @endforeach
</div>
