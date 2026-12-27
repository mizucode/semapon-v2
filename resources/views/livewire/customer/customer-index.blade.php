<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Data Pelanggan</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button
                type="button"
                variant="primary"
                icon="user-plus"
                wire:click="openCreateModal"
            >
                Tambah Pelanggan
            </x-button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <x-stat-card label="Total Pelanggan" :value="number_format($stats['total'])" />
        <x-stat-card label="Baru Bulan Ini" :value="number_format($stats['new_this_month'])" />
        <x-stat-card label="Pelanggan Repeat" :value="number_format($stats['repeat'])" />
        <x-stat-card label="Total Perangkat" :value="number_format($stats['devices'])" />
    </div>

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="relative w-full sm:max-w-md">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                <i data-lucide="search" class="w-4 h-4"></i>
            </div>
            <input
                wire:key="customers-search-input"
                wire:model.live.debounce.300ms="search"
                type="text"
                autocomplete="off"
                placeholder="Cari nama, nomor HP / WA, atau email..."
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
    </div>

    <!-- Customer List -->
    @if($customers->isEmpty())
        <x-empty-state
            icon="users"
            title="Tidak ada pelanggan ditemukan"
            description="{{ $search ? 'Tidak ada data pelanggan yang cocok dengan kata kunci pencarian Anda.' : 'Belum ada data pelanggan yang terdaftar di toko ini.' }}"
            actionLabel="Tambah Pelanggan Baru"
            actionClick="$wire.openCreateModal()"
        />
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nama Pelanggan</th>
                            <th class="py-3 px-5">Kontak & WhatsApp</th>
                            <th class="py-3 px-5">Alamat</th>
                            <th class="py-3 px-5 text-center">Total Servis</th>
                            <th class="py-3 px-5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($customers as $customer)
                            <tr wire:key="customer-row-{{ $customer->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3.5 px-5 max-w-[220px] xl:max-w-xs">
                                    <x-tooltip :text="$customer->name">
                                        <a href="{{ route('customers.show', $customer->id) }}" class="font-semibold text-slate-900 hover:text-primary-600 truncate block transition-colors">
                                            {{ $customer->name }}
                                        </a>
                                    </x-tooltip>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <x-tooltip text="Kirim pesan WhatsApp" class="inline-block">
                                        <a
                                            href="https://wa.me/{{ $customer->formatted_phone }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 text-xs font-normal text-slate-700 hover:text-emerald-600 transition-colors"
                                        >
                                            <x-whatsapp-icon class="w-4 h-4 text-emerald-600 shrink-0" />
                                            <span>{{ $customer->phone }}</span>
                                        </a>
                                    </x-tooltip>
                                </td>
                                <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                    @if($customer->address)
                                        <x-tooltip :text="$customer->address" class="max-w-[200px] lg:max-w-[260px] xl:max-w-xs">
                                            <span class="truncate block cursor-help">{{ $customer->address }}</span>
                                        </x-tooltip>
                                    @else
                                        <span>-</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap font-normal text-slate-600">
                                    {{ $customer->total_orders_count }} servis
                                </td>
                                <td class="py-3.5 px-5 text-center whitespace-nowrap">
                                    <x-button
                                        href="{{ route('customers.show', $customer->id) }}"
                                        variant="primary"
                                        size="sm"
                                        icon="eye"
                                    >
                                        Detail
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
            @foreach($customers as $customer)
                <x-card wire:key="customer-card-{{ $customer->id }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <x-tooltip :text="$customer->name">
                                <a href="{{ route('customers.show', $customer->id) }}" class="text-sm font-semibold text-slate-900 hover:text-primary-600 truncate block">
                                    {{ $customer->name }}
                                </a>
                            </x-tooltip>
                            <div class="mt-1">
                                <a
                                    href="https://wa.me/{{ $customer->formatted_phone }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 text-xs text-slate-600 hover:text-emerald-600 tabular-nums transition-colors"
                                >
                                    <x-whatsapp-icon class="w-3.5 h-3.5 text-emerald-600 shrink-0" />
                                    <span>{{ $customer->phone }}</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    @if($customer->address)
                        <x-tooltip :text="$customer->address" class="mt-2">
                            <p class="text-xs text-slate-500 flex items-center gap-1.5 min-w-0">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                                <span class="truncate">{{ $customer->address }}</span>
                            </p>
                        </x-tooltip>
                    @endif

                    <div class="mt-2.5 text-xs text-slate-500 tabular-nums">
                        {{ $customer->total_orders_count }} riwayat servis
                    </div>

                    <div class="mt-3 pt-3 border-t border-slate-100">
                        <x-button
                            href="{{ route('customers.show', $customer->id) }}"
                            variant="primary"
                            icon="eye"
                            class="w-full"
                        >
                            Detail
                        </x-button>
                    </div>
                </x-card>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-4">
            {{ $customers->links() }}
        </div>
    @endif

    <!-- Create Customer Modal -->
    <div
        x-data
        x-show="$wire.showCreateModal"
        x-cloak
        @keydown.escape.window="$wire.showCreateModal = false"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showCreateModal = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                <div class="pb-3.5 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Tambah Pelanggan Baru</h3>
                </div>

                <form wire:submit="createCustomer" class="space-y-4">
                    <div>
                        <label for="c_name" class="block text-sm font-semibold text-slate-800 mb-2">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="name"
                            type="text"
                            id="c_name"
                            required
                            placeholder="Contoh: Hendra Wijaya"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="c_phone" class="block text-sm font-semibold text-slate-800 mb-2">
                                No. WhatsApp / HP <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="phone"
                                type="tel"
                                id="c_phone"
                                required
                                placeholder="081234567890"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('phone') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="c_email" class="block text-sm font-semibold text-slate-800 mb-2">Email (Opsional)</label>
                            <input
                                wire:model="email"
                                type="email"
                                id="c_email"
                                placeholder="nama@email.com"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('email') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="c_address" class="block text-sm font-semibold text-slate-800 mb-2">Alamat (Opsional)</label>
                        <textarea
                            wire:model="address"
                            id="c_address"
                            rows="2"
                            placeholder="Alamat domisili pelanggan..."
                            class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        ></textarea>
                        @error('address') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="c_notes" class="block text-sm font-semibold text-slate-800 mb-2">Catatan Tambahan (Opsional)</label>
                        <input
                            wire:model="notes"
                            type="text"
                            id="c_notes"
                            placeholder="Pelanggan langganan, rekanan, dll."
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('notes') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showCreateModal = false">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="createCustomer">
                            Simpan Pelanggan
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div
        x-data
        x-show="$wire.showEditModal"
        x-cloak
        @keydown.escape.window="$wire.showEditModal = false"
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-modal="true"
    >
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity" @click="$wire.showEditModal = false"></div>
        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all w-full max-w-xl border border-slate-200 space-y-5">
                <div class="pb-3.5 border-b border-slate-100">
                    <h3 class="text-lg font-bold text-slate-900">Ubah Data Pelanggan</h3>
                </div>

                <form wire:submit="updateCustomer" class="space-y-4">
                    <div>
                        <label for="e_name" class="block text-sm font-semibold text-slate-800 mb-2">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input
                            wire:model="name"
                            type="text"
                            id="e_name"
                            required
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="e_phone" class="block text-sm font-semibold text-slate-800 mb-2">
                                No. WhatsApp / HP <span class="text-rose-500">*</span>
                            </label>
                            <input
                                wire:model="phone"
                                type="tel"
                                id="e_phone"
                                required
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('phone') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="e_email" class="block text-sm font-semibold text-slate-800 mb-2">Email (Opsional)</label>
                            <input
                                wire:model="email"
                                type="email"
                                id="e_email"
                                class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                            >
                            @error('email') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="e_address" class="block text-sm font-semibold text-slate-800 mb-2">Alamat (Opsional)</label>
                        <textarea
                            wire:model="address"
                            id="e_address"
                            rows="2"
                            class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        ></textarea>
                        @error('address') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="e_notes" class="block text-sm font-semibold text-slate-800 mb-2">Catatan Tambahan (Opsional)</label>
                        <input
                            wire:model="notes"
                            type="text"
                            id="e_notes"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                        >
                        @error('notes') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                        <x-button type="button" variant="secondary" @click="$wire.showEditModal = false">
                            Batal
                        </x-button>
                        <x-button type="submit" variant="primary" loading="updateCustomer">
                            Simpan Perubahan
                        </x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
