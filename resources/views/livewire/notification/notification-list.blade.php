<div class="space-y-4 sm:space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <a
                href="{{ route('menu') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
                aria-label="Kembali ke Menu"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Pusat Pengingat & Notifikasi</h1>
        </div>
        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5 shrink-0">
            <x-button
                type="button"
                variant="outline"
                icon="refresh-cw"
                wire:click="scanNow"
                loading="scanNow"
                class="w-full sm:w-auto"
            >
                Pindai
            </x-button>
            <x-button
                type="button"
                variant="primary"
                icon="check-check"
                wire:click="markAllRead"
                loading="markAllRead"
                class="w-full sm:w-auto"
            >
                Tandai Dibaca
            </x-button>
        </div>
    </div>

    <!-- Filter Bar -->
    <x-card rounded="rounded-lg">
        <div class="grid grid-cols-2 sm:flex items-center gap-2">
            <x-button
                type="button"
                :variant="$onlyUnread ? 'primary' : 'outline'"
                size="sm"
                wire:click="$set('onlyUnread', true)"
                class="w-full sm:w-auto"
            >
                Belum Dibaca
            </x-button>
            <x-button
                type="button"
                :variant="!$onlyUnread ? 'primary' : 'outline'"
                size="sm"
                wire:click="$set('onlyUnread', false)"
                class="w-full sm:w-auto"
            >
                Semua Riwayat
            </x-button>
        </div>
    </x-card>

    <!-- Reminders List -->
    <div class="space-y-3">
        @forelse ($reminders as $item)
            @php
                $typeMeta = [
                    'status_changed' => ['icon' => 'refresh-cw', 'badge' => 'Perubahan Status', 'variant' => 'info', 'iconClass' => 'bg-blue-50 text-blue-600'],
                    'overdue_order' => ['icon' => 'clock', 'badge' => 'Order Terlambat', 'variant' => 'danger', 'iconClass' => 'bg-rose-50 text-rose-600'],
                    'ready_unpicked' => ['icon' => 'bell', 'badge' => 'Belum Diambil', 'variant' => 'warning', 'iconClass' => 'bg-amber-50 text-amber-600'],
                    'low_stock' => ['icon' => 'alert-triangle', 'badge' => 'Stok Menipis', 'variant' => 'warning', 'iconClass' => 'bg-orange-50 text-orange-600'],
                    'tech_assigned' => ['icon' => 'wrench', 'badge' => 'Tugas Baru', 'variant' => 'info', 'iconClass' => 'bg-indigo-50 text-indigo-600'],
                ];
                $meta = $typeMeta[$item->type] ?? ['icon' => 'info', 'badge' => 'Pengingat', 'variant' => 'secondary', 'iconClass' => 'bg-slate-100 text-slate-600'];
            @endphp

            <x-card
                wire:key="reminder-{{ $item->id }}"
                rounded="rounded-lg"
                class="{{ $item->is_read ? 'opacity-80' : 'ring-1 ring-primary-100' }} transition-all"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg {{ $meta['iconClass'] }} flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                        </div>

                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <x-badge :variant="$meta['variant']" size="sm">{{ $meta['badge'] }}</x-badge>
                                @if (!$item->is_read)
                                    <span class="w-2 h-2 rounded-full bg-primary-600 inline-block"></span>
                                @endif
                                <span class="text-xs text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
                            </div>

                            <h2 class="text-sm font-bold text-slate-900 leading-snug">{{ $item->title }}</h2>
                            <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $item->message }}</p>
                        </div>
                    </div>

                    @if (($item->reference_type === 'service_order' && $item->reference_id) || ($item->reference_type === 'product' && $item->reference_id) || !$item->is_read)
                        <div class="flex items-center gap-2 pt-3 border-t border-slate-100 sm:pt-0 sm:border-t-0 shrink-0">
                            @if ($item->reference_type === 'service_order' && $item->reference_id)
                                <x-button
                                    :href="route('orders.show', $item->reference_id)"
                                    wire:navigate
                                    variant="primary"
                                    size="sm"
                                    iconRight="arrow-right"
                                    class="flex-1 sm:flex-initial"
                                >
                                    Buka Order
                                </x-button>
                            @elseif ($item->reference_type === 'product' && $item->reference_id)
                                <x-button
                                    :href="route('inventory.index')"
                                    wire:navigate
                                    variant="primary"
                                    size="sm"
                                    iconRight="arrow-right"
                                    class="flex-1 sm:flex-initial"
                                >
                                    Lihat Stok
                                </x-button>
                            @endif

                            @if (!$item->is_read)
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    icon="check"
                                    wire:click="markAsRead('{{ $item->id }}')"
                                    loading="markAsRead('{{ $item->id }}')"
                                    class="flex-1 sm:flex-initial"
                                    title="Tandai Sudah Dibaca"
                                >
                                    Dibaca
                                </x-button>
                            @endif
                        </div>
                    @endif
                </div>
            </x-card>
        @empty
            <x-empty-state
                icon="bell-off"
                title="Tidak Ada Pengingat"
                description="Semua pekerjaan terkelola dengan baik. Tidak ada notifikasi yang memerlukan perhatian saat ini."
                rounded="rounded-lg"
            />
        @endforelse
    </div>

    @if ($reminders->hasPages())
        <div class="mt-4">
            {{ $reminders->links() }}
        </div>
    @endif
</div>
