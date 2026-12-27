<div class="space-y-6 mb-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Daftar Supplier & Mitra Kulakan</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                type="button"
                variant="primary"
                icon="plus"
                wire:click="openCreateModal"
            >
                Tambah Supplier
            </x-button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-5 tabular-nums">
        <x-stat-card label="Total Supplier" :value="number_format($stats['total'])" />
        <x-stat-card label="Supplier Aktif" :value="number_format($stats['active'])" />
        <x-stat-card label="Total Hutang Supplier" :value="'Rp ' . number_format($stats['total_debt'], 0, ',', '.')" />
    </div>

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full sm:max-w-md">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </div>
            <input
                wire:key="suppliers-search-input"
                type="text"
                wire:model.live.debounce.300ms="search"
                autocomplete="off"
                placeholder="Cari nama supplier, nama kontak sales, nomor telepon..."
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

    <!-- Suppliers Content -->
    @if ($suppliers->isEmpty())
        <x-empty-state
            icon="truck"
            title="Belum ada data supplier"
            :description="$search ? 'Tidak ada supplier yang cocok dengan kata kunci pencarian Anda.' : 'Tambahkan data distributor atau toko grosir tempat Anda membeli sparepart dan aksesoris.'"
            :actionLabel="!$search ? 'Tambah Supplier Pertama' : null"
            :actionClick="!$search ? '$wire.openCreateModal()' : null"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nama Supplier</th>
                            <th class="py-3 px-5">Kontak Person</th>
                            <th class="py-3 px-5">Telepon / WhatsApp</th>
                            <th class="py-3 px-5">Alamat</th>
                            <th class="py-3 px-5 text-right">Sisa Hutang</th>
                            <th class="py-3 px-5 text-center">Status</th>
                            <th class="py-3 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach ($suppliers as $item)
                            @php
                                $waNumber = $item->phone ? preg_replace('/[^0-9]/', '', $item->phone) : '';
                                if (str_starts_with($waNumber, '0')) {
                                    $waNumber = '62' . substr($waNumber, 1);
                                }
                            @endphp
                            <tr wire:key="supplier-row-{{ $item->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 max-w-[220px] xl:max-w-xs">
                                    <x-tooltip :text="$item->name">
                                        <span class="font-semibold text-slate-900 text-sm truncate block">{{ $item->name }}</span>
                                    </x-tooltip>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap font-normal text-slate-600">
                                    {{ $item->contact_person ?: '-' }}
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if ($item->phone)
                                        <x-tooltip text="Kirim pesan WhatsApp" class="inline-block">
                                            <a
                                                href="https://wa.me/{{ $waNumber }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1.5 text-xs font-normal text-slate-700 hover:text-emerald-600 transition-colors"
                                            >
                                                <x-whatsapp-icon class="w-4 h-4 text-emerald-600 shrink-0" />
                                                <span>{{ $item->phone }}</span>
                                            </a>
                                        </x-tooltip>
                                    @else
                                        <span class="text-slate-400 font-normal">-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                    @if ($item->address)
                                        <x-tooltip :text="$item->address" class="max-w-[200px] lg:max-w-[260px]">
                                            <span class="truncate block cursor-help">{{ $item->address }}</span>
                                        </x-tooltip>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    @if ($item->total_debt > 0)
                                        <span class="font-semibold text-rose-600">
                                            Rp {{ number_format($item->total_debt, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="text-slate-500 font-normal">Rp 0</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <x-badge :variant="$item->is_active ? 'success' : 'slate'" size="sm">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <x-button
                                        type="button"
                                        variant="primary"
                                        size="sm"
                                        wire:click="openEditModal('{{ $item->id }}')"
                                    >
                                        Edit
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Mobile Cards List -->
        <div class="sm:hidden space-y-3">
            @foreach ($suppliers as $item)
                @php
                    $waNumber = $item->phone ? preg_replace('/[^0-9]/', '', $item->phone) : '';
                    if (str_starts_with($waNumber, '0')) {
                        $waNumber = '62' . substr($waNumber, 1);
                    }
                @endphp
                <x-card wire:key="supplier-card-{{ $item->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <x-tooltip :text="$item->name">
                                <h3 class="text-sm font-semibold text-slate-900 truncate">{{ $item->name }}</h3>
                            </x-tooltip>
                            @if ($item->contact_person)
                                <p class="text-xs text-slate-500 mt-0.5">PIC: {{ $item->contact_person }}</p>
                            @endif
                        </div>
                        <x-badge :variant="$item->is_active ? 'success' : 'slate'" size="sm" class="shrink-0">
                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                        </x-badge>
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-100 space-y-1.5 text-xs tabular-nums">
                        @if ($item->phone)
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">WhatsApp</span>
                                <a
                                    href="https://wa.me/{{ $waNumber }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-slate-700 hover:text-emerald-600"
                                >
                                    <x-whatsapp-icon class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                    <span>{{ $item->phone }}</span>
                                </a>
                            </div>
                        @endif
                        <div class="flex items-center justify-between">
                            <span class="text-slate-500">Sisa Hutang</span>
                            @if ($item->total_debt > 0)
                                <span class="font-semibold text-rose-600">Rp {{ number_format($item->total_debt, 0, ',', '.') }}</span>
                            @else
                                <span class="text-slate-500">Rp 0</span>
                            @endif
                        </div>
                    </div>

                    @if ($item->address)
                        <p class="text-xs text-slate-500 mt-2 line-clamp-1">{{ $item->address }}</p>
                    @endif

                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <x-button
                            type="button"
                            variant="primary"
                            wire:click="openEditModal('{{ $item->id }}')"
                            class="w-full"
                        >
                            Edit
                        </x-button>
                    </div>
                </x-card>
            @endforeach
        </div>

        @if ($suppliers->hasPages())
            <div class="mt-4">
                {{ $suppliers->links() }}
            </div>
        @endif
    @endif

    <!-- Modal: Add / Edit Supplier -->
    @if ($showModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showModal', false)"
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" wire:click="$set('showModal', false)"></div>
            <div class="flex min-h-full items-center justify-center p-4">
                <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                    <div class="pb-3.5 border-b border-slate-100">
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ $isEditing ? 'Edit Data Supplier' : 'Tambah Supplier Baru' }}
                        </h2>
                    </div>

                    <form wire:submit="saveSupplier" class="space-y-4">
                        <div>
                            <label for="s_name" class="block text-sm font-semibold text-slate-800 mb-2">
                                Nama Supplier / Toko Grosir <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="s_name"
                                wire:model="name"
                                required
                                placeholder="Contoh: Grosir Sparepart Roxy Mas"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="s_pic" class="block text-sm font-semibold text-slate-800 mb-2">Nama Kontak / Sales</label>
                            <input
                                type="text"
                                id="s_pic"
                                wire:model="contact_person"
                                placeholder="Contoh: Koh Hendra"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('contact_person') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="s_phone" class="block text-sm font-semibold text-slate-800 mb-2">No. HP / WhatsApp</label>
                                <input
                                    type="tel"
                                    id="s_phone"
                                    wire:model="phone"
                                    placeholder="08123456789"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('phone') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="s_email" class="block text-sm font-semibold text-slate-800 mb-2">Email</label>
                                <input
                                    type="email"
                                    id="s_email"
                                    wire:model="email"
                                    placeholder="sales@supplier.com"
                                    class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                                >
                                @error('email') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="s_address" class="block text-sm font-semibold text-slate-800 mb-2">Alamat Gudang / Toko</label>
                            <textarea
                                id="s_address"
                                wire:model="address"
                                rows="2"
                                placeholder="Alamat lengkap..."
                                class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            ></textarea>
                            @error('address') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="inline-flex items-center gap-2.5 text-sm cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="is_active"
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                >
                                <span class="text-slate-700 font-medium">Supplier Aktif</span>
                            </label>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                            <x-button type="button" variant="secondary" wire:click="$set('showModal', false)">
                                Batal
                            </x-button>
                            <x-button type="submit" variant="primary" loading="saveSupplier">
                                Simpan Supplier
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
