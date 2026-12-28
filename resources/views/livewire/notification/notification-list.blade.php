<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pusat Pengingat & Notifikasi</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                type="button"
                variant="outline"
                icon="refresh-cw"
                wire:click="scanNow"
                loading="scanNow"
            >
                Pindai Sekarang
            </x-button>
            <x-button
                type="button"
                variant="primary"
                icon="check-check"
                wire:click="markAllRead"
                loading="markAllRead"
            >
                Tandai Semua Dibaca
            </x-button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-3.5 rounded-lg border border-slate-200/80 shadow-2xs flex items-center justify-between">
        <div class="flex items-center gap-2">
            <x-button
                type="button"
                :variant="$onlyUnread ? 'primary' : 'secondary'"
                size="sm"
                wire:click="$set('onlyUnread', true)"
            >
                Belum Dibaca Saja
            </x-button>
            <x-button
                type="button"
                :variant="!$onlyUnread ? 'primary' : 'secondary'"
                size="sm"
                wire:click="$set('onlyUnread', false)"
            >
                Semua Riwayat
            </x-button>
        </div>
    </div>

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

            <div
                wire:key="reminder-{{ $item->id }}"
                class="bg-white p-4 sm:p-5 rounded-lg border {{ $item->is_read ? 'border-slate-200/60 opacity-80' : 'border-slate-200 shadow-2xs ring-1 ring-primary-100' }} flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-all"
            >
                <div class="flex items-start space-x-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-lg {{ $meta['iconClass'] }} flex items-center justify-center shrink-0 mt-0.5">
                        <i data-lucide="{{ $meta['icon'] }}" class="w-5 h-5"></i>
                    </div>

                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge :variant="$meta['variant']">{{ $meta['badge'] }}</x-badge>
                            @if (!$item->is_read)
                                <span class="w-2 h-2 rounded-full bg-primary-600 inline-block"></span>
                            @endif
                            <span class="text-3xs text-slate-400">{{ $item->created_at->diffForHumans() }}</span>
                        </div>

                        <h2 class="text-sm font-bold text-slate-900">{{ $item->title }}</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $item->message }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                    @if ($item->reference_type === 'service_order' && $item->reference_id)
                        <x-button
                            :href="route('orders.show', $item->reference_id)"
                            variant="outline"
                            size="sm"
                            iconRight="arrow-right"
                        >
                            Buka Order
                        </x-button>
                    @elseif ($item->reference_type === 'product' && $item->reference_id)
                        <x-button
                            :href="route('inventory.index')"
                            variant="outline"
                            size="sm"
                            iconRight="arrow-right"
                        >
                            Lihat Stok
                        </x-button>
                    @endif

                    @if (!$item->is_read)
                        <button
                            type="button"
                            wire:click="markAsRead('{{ $item->id }}')"
                            class="p-2 text-slate-400 hover:text-slate-700 transition-colors rounded-lg hover:bg-slate-100 cursor-pointer"
                            title="Tandai Sudah Dibaca"
                            aria-label="Tandai Sudah Dibaca"
                        >
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs">
                <x-empty-state
                    icon="bell-off"
                    title="Tidak Ada Pengingat"
                    description="Semua pekerjaan terkelola dengan baik. Tidak ada notifikasi yang memerlukan perhatian saat ini."
                />
            </div>
        @endforelse
    </div>

    @if ($reminders->hasPages())
        <div class="bg-white p-4 rounded-lg border border-slate-200/80 shadow-2xs">
            {{ $reminders->links() }}
        </div>
    @endif
</div>
