<div class="space-y-4 sm:space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <a
                href="{{ route('services.index') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
                aria-label="Kembali ke Katalog Servis"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Kelola Kategori Layanan</h1>
        </div>
        <div class="hidden lg:flex items-center gap-2.5 shrink-0">
            <x-button
                href="{{ route('services.index') }}"
                wire:navigate
                variant="outline"
                icon="arrow-left"
            >
                Kembali
            </x-button>
            <x-button
                type="button"
                variant="primary"
                icon="plus"
                wire:click="openCreateModal"
            >
                Tambah Kategori
            </x-button>
        </div>
    </div>

    <!-- Floating Action Button (Mobile) -->
    <button
        type="button"
        wire:click="openCreateModal"
        class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full shadow-lg shadow-primary-600/30 active:scale-95 transition-all cursor-pointer"
        aria-label="Tambah Kategori"
        title="Tambah Kategori"
    >
        <i data-lucide="plus" class="w-6 h-6"></i>
    </button>

    <!-- Search Bar -->
    <div class="bg-white p-3 sm:p-4 rounded-xl sm:rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full sm:max-w-md">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </div>
            <input
                wire:key="categories-search-input"
                wire:model.live.debounce.300ms="search"
                type="search"
                autocomplete="off"
                placeholder="Cari nama atau deskripsi kategori..."
                class="block w-full rounded-xl border border-slate-200 pl-10 pr-10 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
            >
            @if($search)
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    aria-label="Hapus pencarian"
                    class="absolute inset-y-0 right-0 w-9 flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                >
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- Categories Content -->
    @if($categories->isEmpty())
        <x-empty-state
            icon="folder"
            title="Belum ada kategori layanan"
            description="Buat kategori untuk mengelompokkan layanan servis seperti Layar & LCD, Baterai, atau Software."
            actionLabel="Tambah Kategori Pertama"
            actionClick="$wire.openCreateModal()"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nama Kategori</th>
                            <th class="py-3 px-5">Display</th>
                            <th class="py-3 px-5">Deskripsi</th>
                            <th class="py-3 px-5 text-center">Jumlah Layanan</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($categories as $category)
                            <tr wire:key="cat-row-{{ $category->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="font-semibold text-slate-800">{{ $category->name }}</span>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <x-badge :variant="$category->badge_color ?: 'primary'">
                                        {{ $category->name }}
                                    </x-badge>
                                </td>
                                <td class="py-3.5 px-5 text-xs text-slate-500 font-normal max-w-md">
                                    <span class="line-clamp-1">{{ $category->description ?: '-' }}</span>
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap font-normal text-slate-600">
                                    {{ $category->services_count }} Layanan
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            icon="edit-3"
                                            wire:click="editCategory('{{ $category->id }}')"
                                        >
                                            Edit
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            icon="trash-2"
                                            data-cat-id="{{ $category->id }}"
                                            data-cat-name="{{ $category->name }}"
                                            @click="
                                                const catId = $el.dataset.catId;
                                                const catName = $el.dataset.catName;
                                                Swal.fire({
                                                    title: 'Hapus Kategori?',
                                                    text: 'Hapus kategori ' + catName + '? Layanan di dalam kategori ini tetap tersimpan tanpa kategori.',
                                                    icon: 'warning',
                                                    showCancelButton: true,
                                                    confirmButtonColor: '#e11d48',
                                                    cancelButtonColor: '#64748b',
                                                    confirmButtonText: 'Ya, Hapus',
                                                    cancelButtonText: 'Batal',
                                                    reverseButtons: true,
                                                    customClass: {
                                                        popup: 'rounded-2xl shadow-xl',
                                                        confirmButton: 'rounded-lg text-sm font-semibold px-4 py-2.5',
                                                        cancelButton: 'rounded-lg text-sm font-semibold px-4 py-2.5'
                                                    }
                                                }).then((result) => {
                                                    if (result.isConfirmed) {
                                                        $wire.deleteCategory(catId);
                                                    }
                                                });
                                            "
                                        >
                                            Hapus
                                        </x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List -->
        <div class="sm:hidden space-y-3">
            @foreach($categories as $category)
                <x-card wire:key="cat-card-{{ $category->id }}">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                            <x-badge :variant="$category->badge_color ?: 'primary'" size="sm" class="max-w-[70%] truncate">
                                {{ $category->name }}
                            </x-badge>
                            <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-slate-100 text-slate-600 whitespace-nowrap shrink-0 tabular-nums">
                                {{ $category->services_count }} layanan
                            </span>
                        </div>

                        @if($category->description)
                            <p class="text-xs text-slate-600 line-clamp-2 break-words leading-relaxed">
                                {{ $category->description }}
                            </p>
                        @endif

                        <div class="pt-3 border-t border-slate-100 grid grid-cols-2 gap-2">
                            <x-button
                                type="button"
                                variant="primary"
                                icon="edit-3"
                                wire:click="editCategory('{{ $category->id }}')"
                                class="w-full"
                            >
                                Edit
                            </x-button>
                            <x-button
                                type="button"
                                variant="danger"
                                icon="trash-2"
                                data-cat-id="{{ $category->id }}"
                                data-cat-name="{{ $category->name }}"
                                @click="
                                    const catId = $el.dataset.catId;
                                    const catName = $el.dataset.catName;
                                    Swal.fire({
                                        title: 'Hapus Kategori?',
                                        text: 'Hapus kategori ' + catName + '? Layanan di dalam kategori ini tetap tersimpan tanpa kategori.',
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonColor: '#e11d48',
                                        cancelButtonColor: '#64748b',
                                        confirmButtonText: 'Ya, Hapus',
                                        cancelButtonText: 'Batal',
                                        reverseButtons: true,
                                        customClass: {
                                            popup: 'rounded-2xl shadow-xl',
                                            confirmButton: 'rounded-lg text-sm font-semibold px-4 py-2.5',
                                            cancelButton: 'rounded-lg text-sm font-semibold px-4 py-2.5'
                                        }
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            $wire.deleteCategory(catId);
                                        }
                                    });
                                "
                                class="w-full"
                            >
                                Hapus
                            </x-button>
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $categories->links() }}
        </div>
    @endif

    <!-- Add/Edit Category Modal -->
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
                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-3">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900">{{ $editingCategoryId ? 'Ubah Kategori' : 'Tambah Kategori Baru' }}</h3>
                    <button
                        type="button"
                        @click="$wire.showCategoryModal = false"
                        aria-label="Tutup modal"
                        class="p-1.5 -mr-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <form wire:submit="saveCategory" class="space-y-4">
                    <div>
                        <label for="cat_name" class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">
                            Nama Kategori <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="name"
                            type="text"
                            id="cat_name"
                            required
                            placeholder="Contoh: Layar & Touchscreen"
                            class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="cat_desc" class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">Deskripsi</label>
                        <textarea
                            wire:model="description"
                            id="cat_desc"
                            rows="2"
                            placeholder="Keterangan singkat kategori layanan (opsional)..."
                            class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        ></textarea>
                        @error('description') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div x-data="{ selectedColor: $wire.entangle('badge_color') }">
                        <label class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">
                            Warna Badge <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach($badgeColors as $colorKey => $colorMeta)
                                <label
                                    class="relative flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg border cursor-pointer transition-all"
                                    :class="selectedColor === '{{ $colorKey }}' ? 'bg-primary-50/70 border-primary-500 ring-2 ring-primary-500/15' : 'bg-white border-slate-200 hover:border-slate-300 hover:bg-slate-50/70'"
                                >
                                    <input
                                        type="radio"
                                        name="badge_color"
                                        x-model="selectedColor"
                                        value="{{ $colorKey }}"
                                        class="sr-only"
                                    >
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-3 h-3 rounded-full shrink-0 {{ $colorMeta['dot'] }}"></span>
                                        <span
                                            class="text-xs truncate"
                                            :class="selectedColor === '{{ $colorKey }}' ? 'font-semibold text-primary-900' : 'font-medium text-slate-700'"
                                        >
                                            {{ $colorMeta['label'] }}
                                        </span>
                                    </div>
                                    <span
                                        class="w-3.5 h-3.5 rounded-full flex items-center justify-center shrink-0"
                                        :class="selectedColor === '{{ $colorKey }}' ? 'bg-primary-600 text-white' : 'border border-slate-300 bg-white'"
                                    >
                                        <svg x-show="selectedColor === '{{ $colorKey }}'" x-cloak class="w-2.5 h-2.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('badge_color') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showCategoryModal = false" class="w-full sm:w-auto">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="saveCategory" class="w-full sm:w-auto">
                            Simpan Kategori
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
