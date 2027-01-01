<div class="space-y-4 sm:space-y-6 mb-6 sm:mb-8">
    <!-- Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <a
                href="{{ route('customers.index') }}"
                wire:navigate
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
                aria-label="Kembali ke Data Pelanggan"
            >
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Detail Pelanggan</h1>
        </div>
        <div class="hidden lg:flex items-center gap-2.5 shrink-0">
            <x-button
                href="{{ route('customers.index') }}"
                wire:navigate
                variant="outline"
                icon="arrow-left"
            >
                Kembali
            </x-button>
        </div>
    </div>

    <!-- Customer Profile -->
    <x-card
        :title="$customer->name"
        :subtitle="'Terdaftar sejak ' . $customer->created_at->isoFormat('D MMMM Y')"
        rounded="rounded-lg"
    >
        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 sm:gap-6">
            <div class="min-w-0">
                <dt class="text-xs font-normal text-slate-500">No. WhatsApp / HP</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900 tabular-nums truncate">
                    @if($customer->phone)
                        {{ $customer->phone }}
                    @else
                        <span class="text-slate-400 font-normal">Belum diisi</span>
                    @endif
                </dd>
            </div>

            <div class="min-w-0">
                <dt class="text-xs font-normal text-slate-500">Email</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900 break-all">
                    @if($customer->email)
                        {{ $customer->email }}
                    @else
                        <span class="text-slate-400 font-normal">Belum diisi</span>
                    @endif
                </dd>
            </div>

            <div class="min-w-0">
                <dt class="text-xs font-normal text-slate-500">Alamat</dt>
                <dd class="mt-1 text-sm font-medium text-slate-900 leading-relaxed break-words">
                    @if($customer->address)
                        {{ $customer->address }}
                    @else
                        <span class="text-slate-400 font-normal">Belum diisi</span>
                    @endif
                </dd>
            </div>

            @if($customer->notes)
                <div class="sm:col-span-3 pt-4 border-t border-slate-100">
                    <dt class="text-xs font-normal text-slate-500">Catatan Tambahan</dt>
                    <dd class="mt-1 text-sm text-slate-700 leading-relaxed break-words">{{ $customer->notes }}</dd>
                </div>
            @endif
        </dl>

        <div class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:justify-end gap-2.5">
            @if($customer->formatted_phone)
                <x-button
                    href="https://wa.me/{{ $customer->formatted_phone }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    variant="success"
                    icon="whatsapp"
                    aria-label="Chat WhatsApp {{ $customer->name }}"
                    class="w-full sm:w-auto"
                >
                    WhatsApp
                </x-button>
            @endif
            <x-button
                type="button"
                wire:click="openEditModal"
                variant="outline"
                icon="pencil"
                class="w-full sm:w-auto"
            >
                Edit Pelanggan
            </x-button>
        </div>
    </x-card>

    <!-- Quick Stats -->
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 sm:gap-5 tabular-nums">
        <x-stat-card
            label="Total Servis"
            :value="$customer->total_orders_count . ' Kali'"
            rounded="rounded-lg"
        />
        <x-stat-card
            label="Perangkat Terdaftar"
            :value="$customer->devices->count() . ' Unit'"
            rounded="rounded-lg"
        />
        <x-stat-card
            label="Total Pengeluaran"
            :value="'Rp ' . number_format($customer->total_spent, 0, ',', '.')"
            rounded="rounded-lg"
            class="col-span-2 sm:col-span-1"
        />
    </div>

    <!-- Service History -->
    @if($serviceOrders->isEmpty())
        <x-card title="Riwayat Servis" rounded="rounded-lg">
            <x-empty-state
                icon="clipboard-list"
                title="Belum ada riwayat servis"
                description="Pelanggan ini belum memiliki riwayat transaksi servis."
            />
        </x-card>
    @else
        <!-- Desktop Table -->
        <div class="hidden sm:block">
            <x-card title="Riwayat Servis" rounded="rounded-lg">
                <x-slot:action>
                    <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-xs font-medium tabular-nums">
                        {{ $serviceOrders->total() }} transaksi
                    </span>
                </x-slot:action>

                <div class="-mx-5 -my-5 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-left text-xs tabular-nums">
                        <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                            <tr>
                                <th class="py-3 px-5">No. Order & Tanggal</th>
                                <th class="py-3 px-5">Perangkat</th>
                                <th class="py-3 px-5">Keluhan</th>
                                <th class="py-3 px-5">Teknisi</th>
                                <th class="py-3 px-5 text-right">Biaya</th>
                                <th class="py-3 px-5">Status</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                            @foreach($serviceOrders as $order)
                                <tr wire:key="customer-order-row-{{ $order->id }}" class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="font-semibold text-slate-900 hover:text-primary-600 transition-colors block">
                                            {{ $order->order_number }}
                                        </a>
                                        <span class="text-xs text-slate-400 font-normal block mt-0.5">
                                            {{ $order->created_at->isoFormat('D MMM Y, HH:mm') }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-slate-800">
                                        {{ $order->device?->device_name ?: '-' }}
                                    </td>
                                    <td class="py-3.5 px-5 text-xs text-slate-500 font-normal">
                                        @if($order->complaints)
                                            <x-tooltip :text="$order->complaints" class="max-w-[200px] lg:max-w-[260px]">
                                                <span class="truncate block cursor-help">{{ $order->complaints }}</span>
                                            </x-tooltip>
                                        @else
                                            <span>-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap font-normal text-slate-600">
                                        {{ $order->technician?->name ?: 'Belum ditugaskan' }}
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap text-right font-semibold text-slate-900">
                                        @if($order->total_cost > 0)
                                            Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                        @elseif($order->estimated_cost > 0)
                                            <span class="text-slate-500 font-normal">Est. Rp {{ number_format($order->estimated_cost, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-slate-400 font-normal">-</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-5 whitespace-nowrap">
                                        <x-badge :status="$order->status" size="sm" />
                                    </td>
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <x-button
                                            href="{{ route('orders.show', $order->id) }}"
                                            wire:navigate
                                            variant="primary"
                                            size="sm"
                                            iconRight="chevron-right"
                                        >
                                            Kelola
                                        </x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($serviceOrders->hasPages())
                    <div class="mt-5 pt-4 border-t border-slate-100">
                        {{ $serviceOrders->links() }}
                    </div>
                @endif
            </x-card>
        </div>

        <!-- Mobile Cards -->
        <div class="sm:hidden pt-2 space-y-3">
            <div class="flex items-center justify-between gap-2 px-0.5">
                <h2 class="text-base font-semibold text-slate-900">Riwayat Servis</h2>
                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-xs font-medium tabular-nums">
                    {{ $serviceOrders->total() }} transaksi
                </span>
            </div>

            @foreach($serviceOrders as $order)
                <x-card wire:key="customer-order-card-{{ $order->id }}" rounded="rounded-lg">
                    <div class="space-y-3.5">
                        <!-- 1. Header: Order Number + Status -->
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <a href="{{ route('orders.show', $order->id) }}" wire:navigate class="text-xs font-bold text-slate-900 hover:text-primary-600 truncate">
                                {{ $order->order_number }}
                            </a>
                            <x-status-dot :status="$order->status" />
                        </div>

                        <!-- 2. Device (Primary Title) & Meta -->
                        <div class="space-y-1 min-w-0">
                            <h3 class="text-[15px] font-bold text-slate-900 leading-snug truncate">
                                {{ $order->device?->device_name ?: '-' }}
                            </h3>
                            <p class="text-xs text-slate-500 truncate tabular-nums">
                                {{ $order->created_at->isoFormat('D MMM Y, HH:mm') }}
                                <span class="mx-1 text-slate-300">&bull;</span>
                                {{ $order->technician?->name ?: 'Belum ditugaskan' }}
                            </p>
                        </div>

                        <!-- 3. Complaints -->
                        @if($order->complaints)
                            <p class="text-xs text-slate-600 line-clamp-2 break-words leading-relaxed">
                                <span class="font-medium text-slate-700">Keluhan:</span>
                                {{ $order->complaints }}
                            </p>
                        @endif

                        <!-- 4. Cost -->
                        <div class="flex items-baseline justify-between gap-3 tabular-nums">
                            <span class="text-xs text-slate-500">Biaya Servis</span>
                            <span class="text-base font-bold text-slate-900 whitespace-nowrap shrink-0">
                                @if($order->total_cost > 0)
                                    Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                @elseif($order->estimated_cost > 0)
                                    <span class="text-xs font-medium text-slate-500">Est. Rp {{ number_format($order->estimated_cost, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-xs font-normal text-slate-400">Belum ditentukan</span>
                                @endif
                            </span>
                        </div>

                        <!-- 5. Action -->
                        <div class="pt-3.5 border-t border-slate-100">
                            <x-button
                                href="{{ route('orders.show', $order->id) }}"
                                wire:navigate
                                variant="primary"
                                iconRight="chevron-right"
                                class="w-full"
                            >
                                Kelola Servis
                            </x-button>
                        </div>
                    </div>
                </x-card>
            @endforeach

            @if($serviceOrders->hasPages())
                <div class="pt-1">
                    {{ $serviceOrders->links() }}
                </div>
            @endif
        </div>
    @endif

    <!-- Edit Customer Modal -->
    <x-modal
        wire:key="edit-customer-detail-modal"
        show="$wire.showEditModal"
        close="$wire.showEditModal = false"
        title="Edit Data Pelanggan"
        subtitle="Perbarui informasi profil pelanggan."
        submit="updateCustomer"
    >
        <div class="space-y-4">
            <div>
                <label for="detail_edit_name" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    Nama Lengkap <span class="text-rose-500">*</span>
                </label>
                <input
                    wire:model="name"
                    id="detail_edit_name"
                    type="text"
                    required
                    class="block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                >
                @error('name') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="detail_edit_phone" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        No. WhatsApp / HP <span class="text-rose-500">*</span>
                    </label>
                    <input
                        wire:model="phone"
                        id="detail_edit_phone"
                        type="text"
                        required
                        class="block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    >
                    @error('phone') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="detail_edit_email" class="block text-sm font-semibold text-slate-800 mb-1.5">
                        Email
                    </label>
                    <input
                        wire:model="email"
                        id="detail_edit_email"
                        type="email"
                        class="block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                    >
                    @error('email') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="detail_edit_address" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    Alamat
                </label>
                <textarea
                    wire:model="address"
                    id="detail_edit_address"
                    rows="2"
                    class="block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                ></textarea>
                @error('address') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="detail_edit_notes" class="block text-sm font-semibold text-slate-800 mb-1.5">
                    Catatan Tambahan
                </label>
                <textarea
                    wire:model="notes"
                    id="detail_edit_notes"
                    rows="2"
                    class="block w-full rounded-lg border border-slate-200 px-3.5 py-2.5 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                ></textarea>
                @error('notes') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
            </div>
        </div>

        <x-slot:footer>
            <x-button type="button" variant="secondary" @click="$wire.showEditModal = false" class="w-full sm:w-auto">
                Batal
            </x-button>
            <x-button type="submit" variant="primary" loading="updateCustomer" class="w-full sm:w-auto">
                Simpan Perubahan
            </x-button>
        </x-slot:footer>
    </x-modal>
</div>
