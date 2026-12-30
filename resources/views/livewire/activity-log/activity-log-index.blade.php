<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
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
    <x-card>
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div role="group" aria-label="Kategori aktivitas" class="grid grid-cols-2 gap-2 sm:flex">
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
                        aria-pressed="{{ $category === $key ? 'true' : 'false' }}"
                        class="min-h-9 whitespace-nowrap"
                    >
                        {{ $label }}
                    </x-button>
                @endforeach
            </div>

            <div class="relative w-full xl:w-80 shrink-0">
                <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    autocomplete="off"
                    aria-label="Cari aktivitas"
                    placeholder="Cari aktivitas..."
                    class="block w-full [&::-webkit-search-cancel-button]:hidden pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
                <span wire:loading wire:target="search,category" class="absolute right-3 top-1/2 -translate-y-1/2 text-primary-600">
                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                </span>
                @if ($search !== '')
                    <button
                        type="button"
                        wire:loading.remove
                        wire:target="search,category"
                        wire:click="$set('search', '')"
                        aria-label="Hapus pencarian"
                        class="absolute inset-y-0 right-0 w-9 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                @endif
            </div>
        </div>
    </x-card>

    @php
        $days = $activities->groupBy(fn (array $item) => $item['created_at']?->toDateString() ?? 'unknown');
    @endphp

    @forelse ($days as $day => $entries)
        @php
            $date = $entries->first()['created_at'];
            $dayLabel = $date?->isToday() ? 'Hari ini' : ($date?->isYesterday() ? 'Kemarin' : null);
        @endphp
        <x-card wire:key="day-{{ $day }}">
            <div class="-m-5">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/70 px-4 py-3 sm:px-5">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                        <i data-lucide="calendar-days" class="w-4 h-4 shrink-0 text-primary-600"></i>
                        @if ($dayLabel)
                            {{ $dayLabel }}
                            <span class="text-xs font-medium text-slate-500">{{ $date->isoFormat('D MMMM Y') }}</span>
                        @else
                            {{ $date?->isoFormat('dddd, D MMMM Y') ?? 'Tanpa tanggal' }}
                        @endif
                    </h2>
                    <span class="shrink-0 text-xs font-medium text-slate-500" title="Aktivitas yang ditampilkan">{{ $entries->count() }} aktivitas</span>
                </div>

                <ol class="divide-y divide-slate-100">
                    @foreach ($entries as $item)
                        <li wire:key="{{ $item['id'] }}" class="flex items-start gap-3 px-4 py-4 sm:gap-4 sm:px-5 hover:bg-slate-50/50 transition-colors">
                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl sm:h-10 sm:w-10 {{ $item['iconClass'] }}">
                                <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                            </div>
                            <div class="grid min-w-0 flex-1 grid-cols-1 items-center gap-y-2 sm:grid-cols-[1fr_auto] sm:gap-x-4">
                                <div class="min-w-0 space-y-1.5 [overflow-wrap:anywhere]">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge :variant="$item['variant']" size="sm">{{ $item['badge'] }}</x-badge>
                                        @if ($item['created_at'])
                                            <time datetime="{{ $item['created_at']->toIso8601String() }}" title="{{ $item['created_at']->diffForHumans() }}" class="text-xs font-medium tabular-nums text-slate-500">
                                                {{ $item['created_at']->format('H:i') }}
                                            </time>
                                        @endif
                                    </div>
                                    <h3 class="text-sm font-semibold leading-snug text-slate-900">{{ $item['title'] }}</h3>
                                    <p class="text-xs leading-relaxed text-slate-600 sm:text-sm">{{ $item['description'] }}</p>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-slate-500 [overflow-wrap:anywhere]">
                                    <i data-lucide="user-round" class="h-3.5 w-3.5 shrink-0"></i>
                                    {{ $item['actor'] }}
                                </div>
                                @if ($item['url'])
                                    <x-button
                                        :href="$item['url']"
                                        wire:navigate
                                        variant="outline"
                                        size="sm"
                                        iconRight="arrow-right"
                                        class="justify-self-start sm:col-start-2 sm:row-start-1 sm:row-span-2"
                                    >
                                        {{ $item['urlLabel'] }}
                                    </x-button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </x-card>
    @empty
        @if ($search !== '' || $category !== 'all')
            <x-empty-state icon="search" title="Aktivitas tidak ditemukan" description="Coba kata kunci lain atau pilih kategori berbeda.">
                @if ($search !== '')
                    <x-button class="mt-4" variant="outline" size="sm" wire:click="$set('search', '')">Hapus pencarian</x-button>
                @else
                    <x-button class="mt-4" variant="outline" size="sm" wire:click="$set('category', 'all')">Semua aktivitas</x-button>
                @endif
            </x-empty-state>
        @else
            <x-empty-state icon="history" title="Belum Ada Log Aktivitas" description="Perubahan order servis, transaksi kas, dan mutasi stok akan tercatat otomatis di sini." />
        @endif
    @endforelse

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
