<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Kelola Kategori Produk</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                href="{{ route('inventory.index') }}"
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

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full sm:max-w-md">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </div>
            <input
                wire:key="product-categories-search-input"
                wire:model.live.debounce.300ms="search"
                type="text"
                autocomplete="off"
                placeholder="Cari nama atau deskripsi kategori..."
                class="block w-full rounded-xl border border-slate-200 pl-10 pr-9 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
            >
            @if ($search)
                <button
                    type="button"
                    wire:click="$set('search', '')"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                >
                    <i data-lucide="x" class="w-3.5 h-3.5"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- Categories Content -->
    @if ($categories->isEmpty())
        <x-empty-state
            icon="folder"
            title="Belum ada kategori produk"
            :description="$search ? 'Tidak ada kategori yang cocok dengan kata kunci pencarian Anda.' : 'Buat kategori untuk mengelompokkan barang inventaris seperti Layar & LCD, Baterai, atau Aksesoris.'"
            :actionLabel="!$search ? 'Tambah Kategori Pertama' : null"
            :actionClick="!$search ? '$wire.openCreateModal()' : null"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nama Kategori</th>
                            <th class="py-3 px-5">Deskripsi</th>
                            <th class="py-3 px-5 text-center">Jumlah Barang</th>
                            <th class="py-3 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach ($categories as $category)
                            <tr wire:key="prod-cat-row-{{ $category->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="font-semibold text-slate-900 text-sm">{{ $category->name }}</span>
                                </td>
                                <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                    @if ($category->description)
                                        <x-tooltip :text="$category->description" class="max-w-md">
                                            <span class="truncate block cursor-help">{{ $category->description }}</span>
                                        </x-tooltip>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap font-normal text-slate-600">
                                    {{ $category->products_count }} Barang
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center justify-center gap-2">
                                        <x-button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            wire:click="editCategory('{{ $category->id }}')"
                                        >
                                            Edit
                                        </x-button>
                                        <x-button
                                            type="button"
                                            variant="danger"
                                            size="sm"
                                            data-cat-id="{{ $category->id }}"
                                            data-cat-name="{{ $category->name }}"
                                            @click="
                                                const catId = $el.dataset.catId;
                                                const catName = $el.dataset.catName;
                                                Swal.fire({
                                                    title: 'Hapus Kategori?',
                                                    text: 'Hapus kategori ' + catName + '? Barang di dalam kategori ini tetap tersimpan tanpa kategori.',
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
            @foreach ($categories as $category)
                <x-card wire:key="prod-cat-card-{{ $category->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900 truncate">{{ $category->name }}</h3>
                        <span class="text-xs text-slate-500 shrink-0 tabular-nums">
                            {{ $category->products_count }} Barang
                        </span>
                    </div>
                    @if ($category->description)
                        <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">{{ $category->description }}</p>
                    @endif
                    <div class="mt-3 pt-3 border-t border-slate-100 grid grid-cols-2 gap-2.5">
                        <x-button
                            type="button"
                            variant="primary"
                            wire:click="editCategory('{{ $category->id }}')"
                            class="w-full"
                        >
                            Edit
                        </x-button>
                        <x-button
                            type="button"
                            variant="danger"
                            data-cat-id="{{ $category->id }}"
                            data-cat-name="{{ $category->name }}"
                            @click="
                                const catId = $el.dataset.catId;
                                const catName = $el.dataset.catName;
                                Swal.fire({
                                    title: 'Hapus Kategori?',
                                    text: 'Hapus kategori ' + catName + '? Barang di dalam kategori ini tetap tersimpan tanpa kategori.',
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
                </x-card>
            @endforeach
        </div>

        @if ($categories->hasPages())
            <div class="mt-4">
                {{ $categories->links() }}
            </div>
        @endif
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
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-lg border border-slate-200 space-y-5">
                <div class="pb-3.5 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">{{ $editingCategoryId ? 'Ubah Kategori Produk' : 'Tambah Kategori Produk' }}</h3>
                </div>

                <form wire:submit="saveCategory" class="space-y-4">
                    <div>
                        <label for="prod_cat_name" class="block text-sm font-semibold text-slate-800 mb-2">
                            Nama Kategori <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="name"
                            type="text"
                            id="prod_cat_name"
                            required
                            placeholder="Contoh: Layar & LCD, Baterai, Charger"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="prod_cat_desc" class="block text-sm font-semibold text-slate-800 mb-2">Deskripsi</label>
                        <textarea
                            wire:model="description"
                            id="prod_cat_desc"
                            rows="2"
                            placeholder="Keterangan singkat kategori produk (opsional)..."
                            class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        ></textarea>
                        @error('description') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showCategoryModal = false">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="saveCategory">
                            Simpan Kategori
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
