<div class="space-y-4 sm:space-y-6">
    <!-- Header -->
    <div class="flex items-center gap-2.5">
        <a
            href="{{ route('menu') }}"
            wire:navigate
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
            aria-label="Kembali ke Menu"
        >
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Log Aktivitas</h1>
    </div>

    <!-- Filter & Search Bar -->
    <x-card rounded="rounded-lg">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                @foreach ([
                    'all' => 'Semua',
                    'order' => 'Order Servis',
                    'finance' => 'Keuangan',
                    'inventory' => 'Inventaris',
                ] as $key => $label)
                    <x-button
                        type="button"
                        :variant="$category === $key ? 'primary' : 'outline'"
                        size="sm"
                        wire:click="$set('category', '{{ $key }}')"
                    >
                        {{ $label }}
                    </x-button>
                @endforeach
            </div>

            <div class="relative w-full md:w-72">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nomor order, produk, user..."
                    class="block w-full pl-10 pr-9 py-2.5 sm:py-2 rounded-lg border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
                <span wire:loading wire:target="search,category" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
            </div>
        </div>
    </x-card>

    <!-- Activity Feed -->
    <div class="space-y-3">
        @forelse ($activities as $item)
            <x-card wire:key="{{ $item['id'] }}" rounded="rounded-lg">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg {{ $item['iconClass'] }} flex items-center justify-center shrink-0 mt-0.5">
                            <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                        </div>

                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <x-badge :variant="$item['variant']" size="sm">{{ $item['badge'] }}</x-badge>
                                <span class="text-xs text-slate-500 font-medium truncate">{{ $item['actor'] }}</span>
                                <span class="text-slate-300">•</span>
                                <span class="text-xs text-slate-400" title="{{ $item['created_at']?->isoFormat('D MMMM Y, HH:mm') }} WIB">
                                    {{ $item['created_at']?->diffForHumans() ?? '-' }}
                                </span>
                            </div>

                            <h2 class="text-sm font-bold text-slate-900 leading-snug">{{ $item['title'] }}</h2>
                            <p class="text-xs text-slate-600 leading-relaxed break-words">{{ $item['description'] }}</p>
                        </div>
                    </div>

                    @if ($item['url'])
                        <div class="pt-2.5 border-t border-slate-100 sm:pt-0 sm:border-t-0 shrink-0">
                            <x-button
                                :href="$item['url']"
                                wire:navigate
                                variant="outline"
                                size="sm"
                                iconRight="arrow-right"
                                class="w-full sm:w-auto"
                            >
                                {{ $item['urlLabel'] }}
                            </x-button>
                        </div>
                    @endif
                </div>
            </x-card>
        @empty
            <x-empty-state
                icon="history"
                title="Belum Ada Log Aktivitas"
                description="Aktivitas perubahan order servis, transaksi kas, dan mutasi stok akan tercatat otomatis di sini."
                rounded="rounded-lg"
            />
        @endforelse
    </div>

    @if ($hasMore)
        <div class="flex justify-center">
            <x-button
                type="button"
                variant="outline"
                wire:click="loadMore"
                loading="loadMore"
                class="w-full sm:w-auto"
            >
                Muat Lebih Banyak
            </x-button>
        </div>
    @endif
</div>
