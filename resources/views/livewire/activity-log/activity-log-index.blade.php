<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Log Aktivitas</h1>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-lg border border-slate-200/80 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @foreach ([
                'all' => 'Semua',
                'order' => 'Order Servis',
                'finance' => 'Keuangan',
                'inventory' => 'Inventaris',
            ] as $key => $label)
                <x-button
                    type="button"
                    :variant="$category === $key ? 'primary' : 'secondary'"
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
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nomor order, produk, user..."
                class="block w-full pl-10 pr-9 py-2 rounded-lg border border-slate-200 bg-white text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
            >
            <span wire:loading wire:target="search,category" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
            </span>
        </div>
    </div>

    <!-- Activity Feed -->
    <div class="space-y-3">
        @forelse ($activities as $item)
            <div
                wire:key="{{ $item['id'] }}"
                class="bg-white p-4 sm:p-5 rounded-lg border border-slate-200/80 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-lg {{ $item['iconClass'] }} flex items-center justify-center shrink-0 mt-0.5">
                        <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5"></i>
                    </div>

                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge :variant="$item['variant']">{{ $item['badge'] }}</x-badge>
                            <span class="text-xs text-slate-500 font-medium">{{ $item['actor'] }}</span>
                            <span class="text-slate-300">•</span>
                            <span class="text-2xs text-slate-400" title="{{ $item['created_at']?->isoFormat('D MMMM Y, HH:mm') }} WIB">
                                {{ $item['created_at']?->diffForHumans() ?? '-' }}
                            </span>
                        </div>

                        <h2 class="text-sm font-bold text-slate-900">{{ $item['title'] }}</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $item['description'] }}</p>
                    </div>
                </div>

                @if ($item['url'])
                    <div class="self-end sm:self-center shrink-0">
                        <x-button
                            :href="$item['url']"
                            variant="outline"
                            size="sm"
                            iconRight="arrow-right"
                        >
                            {{ $item['urlLabel'] }}
                        </x-button>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-lg border border-slate-200/80 shadow-2xs">
                <x-empty-state
                    icon="history"
                    title="Belum Ada Log Aktivitas"
                    description="Aktivitas perubahan order servis, transaksi kas, dan mutasi stok akan tercatat otomatis di sini."
                    rounded="rounded-lg"
                />
            </div>
        @endforelse
    </div>

    @if ($hasMore)
        <div class="flex justify-center">
            <x-button
                type="button"
                variant="outline"
                wire:click="loadMore"
                loading="loadMore"
            >
                Muat Lebih Banyak
            </x-button>
        </div>
    @endif
</div>
