<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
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
            @unless (app(\App\Services\TenantContext::class)->isTechnician())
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
            @endunless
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
    <x-card>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5">
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2">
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
            <span wire:loading wire:target="onlyUnread" class="inline-flex items-center gap-1.5 text-xs text-primary-600 self-end sm:self-auto">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                <span>Memuat...</span>
            </span>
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
                    'tech_assigned' => ['icon' => 'wrench', 'badge' => 'Tugas Baru', 'variant' => 'indigo', 'iconClass' => 'bg-indigo-50 text-indigo-600'],
                ];
                $meta = $typeMeta[$item->type] ?? ['icon' => 'info', 'badge' => 'Pengingat', 'variant' => 'slate', 'iconClass' => 'bg-slate-100 text-slate-600'];
                $hasRefAction = ($item->reference_type === 'service_order' || $item->reference_type === 'product') && $item->reference_id;
            @endphp

            <x-card
                wire:key="reminder-{{ $item->id }}"
                class="{{ $item->is_read ? 'opacity-80' : 'ring-1 ring-primary-200/70' }} transition-all"
            >
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl {{ $meta['iconClass'] }} flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="{{ $meta['icon'] }}" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                        </div>

                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <x-badge :variant="$meta['variant']" size="sm" :dot="!$item->is_read">{{ $meta['badge'] }}</x-badge>
                                <span class="text-xs text-slate-400 whitespace-nowrap">{{ $item->created_at->diffForHumans() }}</span>
                            </div>

                            <h2 class="text-sm font-semibold text-slate-900 leading-snug break-words">{{ $item->title }}</h2>
                            <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $item->message }}</p>
                        </div>
                    </div>

                    @if ($hasRefAction || !$item->is_read)
                        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 pt-3 border-t border-slate-100 md:pt-0 md:border-t-0 shrink-0">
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
            />
        @endforelse
    </div>

    @if ($reminders->hasPages())
        <div class="mt-4">
            {{ $reminders->links() }}
        </div>
    @endif
</div>
