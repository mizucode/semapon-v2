<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="min-w-0">
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Katalog Jasa Servis</h1>
        </div>
        @if(!$isTechnician)
            <!-- Mobile: Kelola Kategori only (Tambah Layanan uses FAB) -->
            <div class="lg:hidden shrink-0">
                <x-button
                    href="{{ route('services.categories') }}"
                    variant="outline"
                    size="sm"
                    icon="folder-cog"
                >
                    Kategori
                </x-button>
            </div>

            <!-- Desktop: Both buttons -->
            <div class="hidden lg:flex items-center gap-2.5 shrink-0">
                <x-button
                    href="{{ route('services.categories') }}"
                    variant="outline"
                    icon="folder-cog"
                >
                    Kelola Kategori
                </x-button>
                <x-button
                    type="button"
                    variant="primary"
                    icon="plus"
                    wire:click="openCreateServiceModal"
                >
                    Tambah Layanan
                </x-button>
            </div>
        @endif
    </div>

    <!-- Floating Action Button (Mobile) -->
    @if(!$isTechnician)
        <button
            type="button"
            wire:click="openCreateServiceModal"
            class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full shadow-lg shadow-primary-600/30 active:scale-95 transition-all cursor-pointer"
            aria-label="Tambah Layanan"
            title="Tambah Layanan"
        >
            <i data-lucide="plus" class="w-6 h-6"></i>
        </button>
    @endif

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <x-stat-card label="Total Layanan" :value="$stats['total']" />
        <x-stat-card label="Layanan Aktif" :value="$stats['active']" />
        <x-stat-card label="Layanan Nonaktif" :value="$stats['inactive']" />
        <x-stat-card label="Kategori Layanan" :value="$stats['categories']" />
    </div>

    <!-- Filters & Search Bar (Referensi Order Index) -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row gap-3 items-center justify-between">
            <!-- Search Bar -->
            <div class="relative w-full lg:max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input
                    wire:key="services-search-input"
                    wire:model.live.debounce.300ms="search"
                    type="text"
                    autocomplete="off"
                    placeholder="Cari nama layanan servis..."
                    class="block w-full rounded-xl border border-slate-200 pl-10 pr-9 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                >
                @if($search)
                    <button
                        type="button"
                        wire:click="$set('search', '')"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>

            <!-- Custom Dropdowns -->
            <div class="flex items-center gap-2.5 w-full lg:w-auto">
                <!-- 1. Custom Category Dropdown -->
                <div class="relative flex-1 lg:flex-initial" x-data="{ open: false }">
                    @php
                        $selectedCategoryObj = $categories->firstWhere('id', $selectedCategory);
                        $currentCategoryLabel = $selectedCategoryObj ? $selectedCategoryObj->name : 'Semua Kategori';
                    @endphp

                    <button
                        type="button"
                        @click="open = !open"
                        @click.outside="open = false"
                        class="w-full lg:w-56 flex items-center justify-between px-4 py-3 rounded-xl border {{ $selectedCategory !== '' ? 'border-primary-500 bg-primary-50/50 text-primary-700 font-semibold' : 'border-slate-200 bg-white text-slate-700 font-medium hover:border-slate-300' }} text-sm shadow-2xs transition-all cursor-pointer"
                    >
                        <div class="flex items-center space-x-2 truncate">
                            <i data-lucide="folder" class="w-4 h-4 {{ $selectedCategory !== '' ? 'text-primary-600' : 'text-slate-400' }} shrink-0"></i>
                            <span class="truncate">{{ $currentCategoryLabel }}</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute left-0 lg:right-0 lg:left-auto mt-1.5 w-60 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-40"
                    >
                        <div class="px-3.5 py-1.5 text-3xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            Pilih Kategori
                        </div>
                        <div class="py-1 max-h-64 overflow-y-auto">
                            <button
                                type="button"
                                wire:click="$set('selectedCategory', '')"
                                @click="open = false"
                                class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer {{ $selectedCategory === '' ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
                            >
                                <span class="truncate">Semua Kategori</span>
                                @if($selectedCategory === '')
                                    <i data-lucide="check" class="w-3.5 h-3.5 text-primary-600 shrink-0"></i>
                                @endif
                            </button>

                            @foreach($categories as $category)
                                <button
                                    type="button"
                                    wire:click="$set('selectedCategory', '{{ $category->id }}')"
                                    @click="open = false"
                                    class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer {{ $selectedCategory === $category->id ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
                                >
                                    <span class="truncate">{{ $category->name }}</span>
                                    @if($selectedCategory === $category->id)
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-primary-600 shrink-0"></i>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 2. Custom Status Dropdown -->
                <div class="relative flex-1 lg:flex-initial" x-data="{ open: false }">
                    @php
                        $statusOptions = [
                            '' => ['label' => 'Semua Status', 'dot' => null],
                            'active' => ['label' => 'Aktif', 'dot' => 'bg-emerald-500'],
                            'inactive' => ['label' => 'Nonaktif', 'dot' => 'bg-slate-400'],
                        ];
                        $currentStatusMeta = $statusOptions[$statusFilter] ?? $statusOptions[''];
                    @endphp

                    <button
                        type="button"
                        @click="open = !open"
                        @click.outside="open = false"
                        class="w-full lg:w-48 flex items-center justify-between px-4 py-3 rounded-xl border {{ $statusFilter !== '' ? 'border-primary-500 bg-primary-50/50 text-primary-700 font-semibold' : 'border-slate-200 bg-white text-slate-700 font-medium hover:border-slate-300' }} text-sm shadow-2xs transition-all cursor-pointer"
                    >
                        <div class="flex items-center space-x-2 truncate">
                            @if($currentStatusMeta['dot'])
                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $currentStatusMeta['dot'] }}"></span>
                            @else
                                <i data-lucide="activity" class="w-4 h-4 text-slate-400 shrink-0"></i>
                            @endif
                            <span class="truncate">{{ $currentStatusMeta['label'] }}</span>
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform duration-200" :class="{ 'rotate-180': open }"></i>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-1.5 w-52 bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-40"
                    >
                        <div class="px-3.5 py-1.5 text-3xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            Pilih Status
                        </div>
                        <div class="py-1">
                            @foreach($statusOptions as $val => $meta)
                                <button
                                    type="button"
                                    wire:click="$set('statusFilter', '{{ $val }}')"
                                    @click="open = false"
                                    class="w-full flex items-center justify-between px-3.5 py-2 text-xs text-left transition-colors cursor-pointer {{ $statusFilter === $val ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
                                >
                                    <div class="flex items-center space-x-2 truncate">
                                        <span class="w-2 h-2 rounded-full shrink-0 {{ $meta['dot'] ?? 'bg-transparent' }}"></span>
                                        <span class="truncate">{{ $meta['label'] }}</span>
                                    </div>
                                    @if($statusFilter === $val)
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-primary-600 shrink-0"></i>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Services Content -->
    @if($services->isEmpty())
        <x-empty-state
            icon="sparkles"
            title="Belum ada layanan servis"
            :description="$isTechnician ? 'Belum ada daftar tarif layanan servis yang tersedia saat ini.' : 'Tambahkan jenis-jenis layanan jasa servis HP yang Anda sediakan di konter Anda.'"
            :actionLabel="$isTechnician ? null : 'Tambah Layanan Pertama'"
            :actionClick="$isTechnician ? null : '$wire.openCreateServiceModal()'"
        />
    @else
        <!-- Desktop Table (Referensi Order Index) -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Layanan & Deskripsi</th>
                            <th class="py-3 px-5">Kategori</th>
                            <th class="py-3 px-5">Garansi</th>
                            <th class="py-3 px-5 text-right">Ongkos Kerja</th>
                            <th class="py-3 px-5">Status</th>
                            @if(!$isTechnician)
                                <th class="py-3 px-5 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($services as $service)
                            <tr wire:key="service-row-{{ $service->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 max-w-xs">
                                    <span class="font-semibold text-slate-900 text-sm block">{{ $service->name }}</span>
                                    @if($service->description)
                                        <x-tooltip :text="$service->description">
                                            <span class="text-xs text-slate-500 font-normal line-clamp-1 mt-0.5 block">
                                                {{ $service->description }}
                                            </span>
                                        </x-tooltip>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <x-badge :variant="$service->category?->badge_color ?: 'primary'">
                                        {{ $service->category?->name ?: 'Umum' }}
                                    </x-badge>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap text-xs text-slate-600 font-normal">
                                    <span class="inline-flex items-center gap-1">
                                        <i data-lucide="shield-check" class="w-3.5 h-3.5 text-slate-400"></i>
                                        Garansi {{ $service->warranty_days }} Hari
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap text-right font-bold text-slate-900 text-sm">
                                    Rp {{ number_format($service->price, 0, ',', '.') }}
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <x-badge :variant="$service->is_active ? 'success' : 'slate'">
                                        {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                @if(!$isTechnician)
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            icon="edit-3"
                                            wire:click="editService('{{ $service->id }}')"
                                        >
                                            Edit
                                        </x-button>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List (Referensi Order Index) -->
        <div class="sm:hidden space-y-3">
            @foreach($services as $service)
                <x-card wire:key="service-card-{{ $service->id }}">
                    <div class="space-y-3.5">
                        <!-- 1. Header: Category Badge + Dot Status -->
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <x-badge :variant="$service->category?->badge_color ?: 'primary'" size="sm">
                                {{ $service->category?->name ?: 'Umum' }}
                            </x-badge>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 whitespace-nowrap shrink-0">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $service->is_active ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                <span>{{ $service->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </span>
                        </div>

                        <!-- 2. Service Name & Description -->
                        <div class="space-y-1 min-w-0">
                            <h3 class="text-[15px] font-bold text-slate-900 leading-snug">
                                {{ $service->name }}
                            </h3>
                            @if($service->description)
                                <p class="text-xs text-slate-600 line-clamp-2 break-words leading-relaxed">
                                    {{ $service->description }}
                                </p>
                            @endif
                        </div>

                        <!-- 3. Price & Meta -->
                        <div class="space-y-1.5 tabular-nums">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-xs text-slate-500">Ongkos Kerja</span>
                                <span class="text-base font-bold text-slate-900 whitespace-nowrap shrink-0">
                                    Rp {{ number_format($service->price, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex items-center text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Garansi {{ $service->warranty_days }} Hari
                                </span>
                            </div>
                        </div>

                        <!-- 4. Action Button -->
                        @if(!$isTechnician)
                            <div class="pt-3.5 border-t border-slate-100">
                                <x-button
                                    type="button"
                                    variant="primary"
                                    icon="edit-3"
                                    wire:click="editService('{{ $service->id }}')"
                                    class="w-full"
                                >
                                    Edit Layanan
                                </x-button>
                            </div>
                        @endif
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $services->links() }}
        </div>
    @endif

    @if(!$isTechnician)
        <!-- Add/Edit Service Modal -->
        <div
            x-data
            x-show="$wire.showServiceModal"
            x-cloak
            @keydown.escape.window="$wire.showServiceModal = false"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showServiceModal = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-2xl border border-slate-200 space-y-4 sm:space-y-5">
                    <div class="pb-3 border-b border-slate-100">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ $editingServiceId ? 'Ubah Layanan Servis' : 'Tambah Layanan Baru' }}</h3>
                    </div>

                    <form wire:submit="saveService" class="space-y-4">
                        <!-- Custom Dropdown Kategori -->
                        <div
                            x-data="{
                                openCat: false,
                                selectedCatId: $wire.entangle('category_id'),
                                catNames: @js($categories->pluck('name', 'id')->all())
                            }"
                            @click.outside="openCat = false"
                            class="relative"
                        >
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Kategori Layanan</label>
                            <button
                                type="button"
                                @click="openCat = !openCat"
                                class="w-full flex items-center justify-between gap-2 px-4 py-3 rounded-lg border text-sm transition-all cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                                :class="selectedCatId && catNames[selectedCatId] ? 'border-primary-500 bg-primary-50/40 text-primary-900 font-semibold' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300'"
                            >
                                <span class="truncate" x-text="selectedCatId && catNames[selectedCatId] ? catNames[selectedCatId] : 'Pilih Kategori (Opsional)'">
                                    Pilih Kategori (Opsional)
                                </span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" :class="{ 'rotate-180': openCat }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </button>

                            <div
                                x-show="openCat"
                                x-cloak
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="absolute left-0 right-0 mt-1.5 bg-white rounded-lg shadow-xl border border-slate-200 py-1.5 z-50 max-h-56 overflow-y-auto divide-y divide-slate-50"
                            >
                                <button
                                    type="button"
                                    @click="selectedCatId = ''; openCat = false"
                                    class="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left transition-colors cursor-pointer"
                                    :class="!selectedCatId ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-600 hover:bg-slate-50'"
                                >
                                    <span>Tanpa Kategori (Umum)</span>
                                    <svg x-show="!selectedCatId" x-cloak class="w-4 h-4 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                </button>

                                @foreach($categories as $category)
                                    <button
                                        type="button"
                                        @click="selectedCatId = '{{ $category->id }}'; openCat = false"
                                        class="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left transition-colors cursor-pointer"
                                        :class="selectedCatId === '{{ $category->id }}' ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'"
                                    >
                                        <span class="truncate">{{ $category->name }}</span>
                                        <svg x-show="selectedCatId === '{{ $category->id }}'" x-cloak class="w-4 h-4 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="s_name" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nama Layanan / Ongkos Kerja <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="name"
                                type="text"
                                id="s_name"
                                required
                                placeholder="Contoh: Jasa Ganti LCD iPhone"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="s_desc" class="block text-sm font-semibold text-slate-800 mb-2">Deskripsi / Ruang Lingkup</label>
                            <textarea
                                wire:model="description"
                                id="s_desc"
                                rows="2"
                                placeholder="Pengerjaan termasuk pembersihan lem dan pengeleman ulang..."
                                class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            ></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="s_price" class="block text-sm font-semibold text-slate-800 mb-2">
                                    Tarif Ongkos <span class="text-rose-500">*</span>
                                </label>
                                <div
                                    x-data="{
                                        rawPrice: $wire.entangle('price'),
                                        displayPrice: '',
                                        init() {
                                            this.syncFromWire(this.rawPrice);
                                            this.$watch('rawPrice', (val) => this.syncFromWire(val));
                                        },
                                        syncFromWire(val) {
                                            const num = Number(val || 0);
                                            this.displayPrice = num > 0 ? new Intl.NumberFormat('id-ID').format(num) : '';
                                        },
                                        updatePrice(e) {
                                            const digits = (e.target.value || '').replace(/\D/g, '');
                                            const num = digits ? Number(digits) : 0;
                                            this.rawPrice = num;
                                            this.displayPrice = digits ? new Intl.NumberFormat('id-ID').format(num) : '';
                                        }
                                    }"
                                    class="relative"
                                >
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">
                                        Rp
                                    </span>
                                    <input
                                        id="s_price"
                                        type="text"
                                        inputmode="numeric"
                                        :value="displayPrice"
                                        @input="updatePrice($event)"
                                        placeholder="0"
                                        class="block w-full rounded-lg border border-slate-200 pl-10 pr-4 py-3 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                    >
                                </div>
                                @error('price') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="s_warranty" class="block text-sm font-semibold text-slate-800 mb-2">Garansi (Hari)</label>
                                <input
                                    wire:model="warranty_days"
                                    type="number"
                                    id="s_warranty"
                                    required
                                    min="0"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                            </div>
                        </div>

                        @if($editingServiceId)
                            <div
                                x-data="{ active: $wire.entangle('is_active') }"
                                class="flex items-center justify-between gap-4 p-4 rounded-lg border border-slate-200 bg-slate-50/70"
                            >
                                <div class="min-w-0">
                                    <span class="block text-sm font-semibold text-slate-800">Status Layanan</span>
                                    <span
                                        class="block text-xs text-slate-500 mt-0.5"
                                        x-text="active ? 'Aktif — tampil di pilihan layanan order servis' : 'Nonaktif — disembunyikan sementara dari pilihan order'"
                                    >
                                        {{ $is_active ? 'Aktif — tampil di pilihan layanan order servis' : 'Nonaktif — disembunyikan sementara dari pilihan order' }}
                                    </span>
                                </div>
                                <x-toggle x-model="active" id="s_is_active" />
                            </div>
                        @endif

                        <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                            <x-button type="button" variant="secondary" @click="$wire.showServiceModal = false" class="w-full sm:w-auto">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="saveService" class="w-full sm:w-auto">
                                Simpan Layanan
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Category Modal -->
        <div
            x-data
            x-show="$wire.showCategoryModal"
            x-cloak
            @keydown.escape.window="$wire.showCategoryModal = false"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showCategoryModal = false"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-4 sm:p-6 shadow-2xl transition-all w-full max-w-lg border border-slate-200 space-y-4 sm:space-y-5">
                    <div class="pb-3 border-b border-slate-100">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">Tambah Kategori Baru</h3>
                    </div>

                    <form wire:submit="createCategory" class="space-y-4">
                        <div>
                            <label for="cat_name" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nama Kategori <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="new_category_name"
                                type="text"
                                id="cat_name"
                                required
                                placeholder="Contoh: Layar & Touchscreen"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('new_category_name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                            <x-button type="button" variant="secondary" @click="$wire.showCategoryModal = false" class="w-full sm:w-auto">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="createCategory" class="w-full sm:w-auto">
                                Tambah Kategori
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
