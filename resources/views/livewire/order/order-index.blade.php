<div class="space-y-6">
    <!-- Hearder -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Antrean & Riwayat Order Servis</h1>
        </div>
        @if(!$isTechnician)
            <div class="hidden lg:block">
                <x-button href="{{ route('orders.create') }}" icon="plus">
                    Tambah Servis
                </x-button>
            </div>
        @endif
    </div>

    <!-- Floating Action Button (Mobile) -->
    @if(!$isTechnician)
        <a href="{{ route('orders.create') }}"
            class="lg:hidden fixed bottom-20 right-4 z-40 inline-flex items-center justify-center w-12 h-12 bg-primary-600 hover:bg-primary-700 text-white rounded-full shadow-lg shadow-primary-600/30 active:scale-95 transition-all"
            aria-label="Tambah Servis" title="Tambah Servis">
            <i data-lucide="plus" class="w-6 h-6"></i>
        </a>
    @endif

    <!-- Quick Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
        <x-stat-card label="Antrean & Proses" :value="$stats['total_active']" />
        <x-stat-card label="Siap Diambil" :value="$stats['waiting_pickup']" />
        <x-stat-card label="Selesai Hari Ini" :value="$stats['completed_today']" />
        <x-stat-card label="Servis Bulan Ini" :value="$stats['total_month']" />
    </div>

    <!-- Filters & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col lg:flex-row gap-3 items-center justify-between">
            <!-- Search Bar -->
            <div class="relative w-full lg:max-w-md">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                    <i data-lucide="search" class="w-4 h-4"></i>
                </div>
                <input wire:key="orders-search-input" wire:model.live.debounce.300ms="search" type="text"
                    autocomplete="off" placeholder="Cari nomor nota (#ORD), nama, HP, atau tipe HP..."
                    class="block w-full rounded-xl border border-slate-200 pl-10 pr-9 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all">
                @if($search)
                    <button type="button" wire:click="$set('search', '')"
                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 transition-colors">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                @endif
            </div>

            <!-- Custom Dropdowns -->
            <div class="flex items-center gap-2.5 w-full lg:w-auto">
                <!-- 1. Custom Status Dropdown -->
                <div class="relative min-w-0 flex-1 lg:flex-initial" x-data="{ open: false }">
                    @php
                        $statusLabels = [
                            '' => 'Semua Status',
                            'received' => 'Menunggu Diagnosa',
                            'diagnosing' => 'Sedang Diagnosa',
                            'waiting_approval' => 'Tunggu Konfirmasi',
                            'in_progress' => 'Dalam Pengerjaan',
                            'waiting_parts' => 'Menunggu Sparepart',
                            'testing' => 'Pengujian (QC)',
                            'ready_for_pickup' => 'Siap Diambil',
                            'completed' => 'Selesai',
                            'picked_up' => 'Sudah Diambil',
                            'unrepairable' => 'Tidak Bisa Diperbaiki',
                            'cancelled' => 'Dibatalkan',
                            'pending' => 'Menunggu',
                        ];
                        $currentStatusLabel = $statusLabels[$statusFilter] ?? 'Semua Status';
                    @endphp

                    <button type="button" @click="open = !open" @click.outside="open = false"
                        class="w-full lg:w-56 flex items-center justify-between px-2.5 sm:px-4 py-3 rounded-xl border {{ $statusFilter !== '' ? 'border-primary-500 bg-primary-50/50 text-primary-700 font-semibold' : 'border-slate-200 bg-white text-slate-700 font-medium hover:border-slate-300' }} text-sm shadow-2xs transition-all cursor-pointer">
                        <div class="flex items-center space-x-2 truncate">
                            @if($statusFilter)
                                                    <span
                                                        class="w-2.5 h-2.5 rounded-full shrink-0 {{ 
                                                                                                                                                            $statusFilter === 'received' ? 'bg-blue-600' :
                                ($statusFilter === 'diagnosing' ? 'bg-purple-600' :
                                    ($statusFilter === 'waiting_approval' ? 'bg-amber-500' :
                                        ($statusFilter === 'in_progress' ? 'bg-indigo-600' :
                                            ($statusFilter === 'waiting_parts' ? 'bg-orange-500' :
                                                ($statusFilter === 'testing' ? 'bg-violet-600' :
                                                    ($statusFilter === 'ready_for_pickup' ? 'bg-sky-500' :
                                                        ($statusFilter === 'completed' ? 'bg-emerald-500' :
                                                            ($statusFilter === 'picked_up' ? 'bg-slate-700' :
                                                                ($statusFilter === 'unrepairable' ? 'bg-rose-600' :
                                                                    ($statusFilter === 'cancelled' ? 'bg-rose-500' :
                                                                        ($statusFilter === 'pending' ? 'bg-amber-500' : 'bg-slate-400')))))))))))
                                                                                                                                                        }}"></span>
                            @else
                                <i data-lucide="activity"
                                    class="w-4 h-4 {{ $statusFilter !== '' ? 'text-primary-600' : 'text-slate-400' }} shrink-0"></i>
                            @endif
                            <span class="truncate">{{ $currentStatusLabel }}</span>
                        </div>
                        <i data-lucide="chevron-down"
                            class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform duration-200"
                            :class="{ 'rotate-180': open }"></i>
                    </button>

                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute left-0 lg:right-0 lg:left-auto mt-1.5 w-64 sm:w-60 max-w-[calc(100vw-4.25rem)] bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-40"
                    >
                        <div class="px-3.5 py-2 sm:py-1.5 text-[11px] sm:text-3xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                            Pilih Status
                        </div>
                        <div class="py-1 max-h-64 overflow-y-auto">
                            @foreach($statusLabels as $value => $label)
                                <button type="button" wire:click="$set('statusFilter', '{{ $value }}')"
                                    @click="open = false"
                                    class="w-full flex items-center justify-between px-3.5 py-2.5 sm:py-2 text-sm sm:text-xs text-left transition-colors cursor-pointer {{ $statusFilter === (string)$value ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
                                >
                                    <div class="flex items-center space-x-2 truncate">
                                        @if($value)
                                                                    <span
                                                                        class="w-2 h-2 rounded-full shrink-0 {{ 
                                                                                                                                                                                                                $value === 'received' ? 'bg-blue-600' :
                                            ($value === 'diagnosing' ? 'bg-purple-600' :
                                                ($value === 'waiting_approval' ? 'bg-amber-500' :
                                                    ($value === 'in_progress' ? 'bg-indigo-600' :
                                                        ($value === 'waiting_parts' ? 'bg-orange-500' :
                                                            ($value === 'testing' ? 'bg-violet-600' :
                                                                ($value === 'ready_for_pickup' ? 'bg-sky-500' :
                                                                    ($value === 'completed' ? 'bg-emerald-500' :
                                                                        ($value === 'picked_up' ? 'bg-slate-700' :
                                                                            ($value === 'unrepairable' ? 'bg-rose-600' :
                                                                                ($value === 'cancelled' ? 'bg-rose-500' :
                                                                                    ($value === 'pending' ? 'bg-amber-500' : 'bg-slate-400')))))))))))
                                                                                                                                                                                                            }}"></span>
                                        @else
                                            <span class="w-2 h-2 rounded-full shrink-0 bg-transparent"></span>
                                        @endif
                                        <span class="truncate">{{ $label }}</span>
                                    </div>
                                    @if($statusFilter === (string) $value)
                                        <i data-lucide="check" class="w-3.5 h-3.5 text-primary-600 shrink-0"></i>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                @if(!$isTechnician)
                    <!-- 2. Custom Technician Dropdown with Autocomplete -->
                    @php
                        $selectedTech = $technicians->first(fn($t) => (string) $t->user_id === (string) $technicianFilter || (string) $t->user?->id === (string) $technicianFilter);
                        $currentTechLabel = $selectedTech ? ($selectedTech->user->name ?? 'Teknisi') : 'Semua Teknisi';
                        $techSearchItems = $technicians->filter(fn($t) => $t->user)->map(fn($t) => [
                            'id' => (string) $t->user->id,
                            'name' => $t->user->name,
                        ])->values()->all();
                    @endphp

                    <div class="relative min-w-0 flex-1 lg:flex-initial" x-data="{
                                                open: false,
                                                techSearch: '',
                                                items: @js($techSearchItems),
                                                get filteredItems() {
                                                    const q = this.techSearch.trim().toLowerCase();
                                                    if (!q) return this.items;
                                                    return this.items.filter(item => item.name.toLowerCase().includes(q));
                                                },
                                                toggle() {
                                                    this.open = !this.open;
                                                    if (this.open) {
                                                        this.$nextTick(() => this.$refs.techSearchInput?.focus());
                                                    }
                                                }
                                            }" @click.outside="open = false" @keydown.escape.window="open = false">
                        <button type="button" @click="toggle()"
                            class="w-full lg:w-56 flex items-center justify-between px-2.5 sm:px-4 py-3 rounded-xl border {{ $technicianFilter !== '' ? 'border-primary-500 bg-primary-50/50 text-primary-700 font-semibold' : 'border-slate-200 bg-white text-slate-700 font-medium hover:border-slate-300' }} text-sm shadow-2xs transition-all cursor-pointer">
                            <div class="flex items-center space-x-2 truncate">
                                <i data-lucide="user"
                                    class="w-4 h-4 {{ $technicianFilter !== '' ? 'text-primary-600' : 'text-slate-400' }} shrink-0"></i>
                                <span class="truncate">{{ $currentTechLabel }}</span>
                            </div>
                            <i data-lucide="chevron-down"
                                class="w-4 h-4 text-slate-400 shrink-0 ml-1.5 transition-transform duration-200"
                                :class="{ 'rotate-180': open }"></i>
                        </button>

                        <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-1.5 w-72 sm:w-64 max-w-[calc(100vw-4.25rem)] bg-white rounded-2xl shadow-xl border border-slate-100 py-1.5 z-40 overflow-hidden"
                        >
                            <div class="px-3.5 py-2 sm:py-1.5 text-[11px] sm:text-3xs font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                Pilih Teknisi
                            </div>

                            <div class="p-2 border-b border-slate-100 bg-slate-50/60">
                                <div class="relative">
                                    <input x-ref="techSearchInput" x-model="techSearch" type="text" autocomplete="off"
                                        placeholder="Cari nama teknisi..."
                                        class="block w-full rounded-lg border border-slate-200 bg-white pl-3 pr-8 py-2.5 sm:py-2 text-sm sm:text-xs text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                                    >
                                    <button
                                        type="button"
                                        x-show="techSearch.length > 0"
                                        x-cloak
                                        @click="techSearch = ''; $refs.techSearchInput?.focus()"
                                        class="absolute inset-y-0 right-0 w-8 flex items-center justify-center text-slate-400 hover:text-slate-600 cursor-pointer"
                                    >
                                        <i data-lucide="x" class="w-4 h-4 sm:w-3.5 sm:h-3.5"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="py-1 max-h-60 overflow-y-auto no-scrollbar">
                                <button type="button" x-show="!techSearch.trim()" wire:click="$set('technicianFilter', '')"
                                    @click="open = false; techSearch = ''"
                                    class="w-full flex items-center justify-between px-3.5 py-2.5 sm:py-2 text-sm sm:text-xs text-left transition-colors cursor-pointer {{ $technicianFilter === '' ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}"
                                >
                                    <span>Semua Teknisi</span>
                                    @if($technicianFilter === '')
                                        <i data-lucide="check" class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-primary-600"></i>
                                    @endif
                                </button>

                                <template x-for="item in filteredItems" :key="item.id">
                                    <button type="button"
                                        @click="$wire.set('technicianFilter', item.id); open = false; techSearch = ''"
                                        class="w-full flex items-center justify-between px-3.5 py-2.5 sm:py-2 text-sm sm:text-xs text-left transition-colors cursor-pointer"
                                        :class="'{{ (string) $technicianFilter }}' === item.id ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate" x-text="item.name.includes('(Teknisi)') ? item.name : item.name + ' (Teknisi)'"></span>
                                        <svg
                                            x-show="'{{ (string) $technicianFilter }}' === item.id"
                                            class="w-4 h-4 sm:w-3.5 sm:h-3.5 text-primary-600 shrink-0 ml-2"
                                            xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                    </button>
                                </template>

                                <div x-show="filteredItems.length === 0" x-cloak
                                    class="px-3.5 py-3 text-center text-xs text-slate-400">
                                    Teknisi tidak ditemukan.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Orders Content (Table on Desktop, Cards on Mobile) -->
    @if($orders->isEmpty())
        <x-empty-state icon="clipboard-list" title="Tidak ada order ditemukan" :description="$isTechnician ? 'Belum ada order servis yang ditugaskan kepada Anda atau sesuai dengan filter pencarian.' : 'Tidak ada order servis HP yang sesuai dengan filter atau kata kunci Anda.'" :actionLabel="$isTechnician ? null : 'Tambah Servis'"
            :actionUrl="$isTechnician ? null : route('orders.create')" />
    @else
        <svg class="absolute w-0 h-0" aria-hidden="true">
            <defs><x-whatsapp-icon id="orders-whatsapp" class="w-full h-full" /></defs>
        </svg>
        <!-- Desktop Table -->
        <x-tooltip delegated class="hidden sm:block bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-left text-xs">
                    <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider font-semibold text-3xs">
                        <tr>
                            <th class="py-3 px-5">Nota & Tanggal</th>
                            <th class="py-3 px-5">Pelanggan & Unit</th>
                            <th class="py-3 px-5">Keluhan & Teknisi</th>
                            <th class="py-3 px-5">Status</th>
                            <th class="py-3 px-5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                        @foreach($orders as $order)
                            <tr wire:key="order-row-{{ $order->id }}" class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-3 px-5 whitespace-nowrap">
                                    <a href="{{ route('orders.show', $order->id) }}"
                                        class="font-bold text-slate-900 hover:text-primary-600 block">
                                        {{ $order->order_number }}
                                    </a>
                                    <span
                                        class="text-xs text-slate-400 block font-normal mt-0.5">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                                </td>
                                <td class="py-3 px-5 max-w-[220px] lg:max-w-[260px] xl:max-w-xs">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        @if (mb_strlen($order->customer->name) > 16)
                                            <div data-tooltip="{{ $order->customer->name }}" class="min-w-0">
                                                <span
                                                    class="font-semibold text-slate-800 truncate block">{{ \Illuminate\Support\Str::limit($order->customer->name, 16) }}</span>
                                            </div>
                                        @else
                                            <span class="font-semibold text-slate-800 truncate">{{ $order->customer->name }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-600 mt-0.5 truncate">
                                        <span class="font-medium text-slate-700">{{ $order->device?->brand }}
                                            {{ $order->device?->model }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-5 max-w-[180px] lg:max-w-[220px] xl:max-w-xs">
                                    <div @if($order->complaints) data-tooltip="{{ $order->complaints }}" @endif>
                                        <p class="text-xs text-slate-700 truncate">
                                            {{ $order->complaints ?: '-' }}
                                        </p>
                                    </div>
                                    <div class="mt-0.5 text-xs text-slate-500">
                                        @if($order->technician)
                                            <span class="truncate block">{{ $order->technician->name }}</span>
                                        @else
                                            <span class="text-slate-400">Belum ditugaskan</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3 px-5 whitespace-nowrap">
                                    <x-status-dot :status="$order->status" />
                                </td>
                                <td class="py-3 px-5 text-right whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        @if($order->customer->phone)
                                            <a href="https://wa.me/{{ $order->customer->formatted_phone }}" target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex shrink-0 items-center justify-center h-8 px-3 gap-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition-all active:translate-y-px cursor-pointer"
                                                title="Chat WhatsApp {{ $order->customer->name }}"
                                                aria-label="Chat WhatsApp {{ $order->customer->name }}">
                                                <svg class="w-3.5 h-3.5 shrink-0" aria-hidden="true"><use href="#orders-whatsapp"/></svg>
                                                <span>Hubungi</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('orders.show', $order->id) }}"
                                            class="inline-flex shrink-0 items-center justify-center h-8 px-3 gap-1 text-xs font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-all active:translate-y-px shadow-xs cursor-pointer"
                                            title="Buka Lembar Kerja & Update Status">
                                            <span>Kelola</span>
                                            <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-tooltip>

        <!-- Mobile Cards List -->
        <div class="sm:hidden space-y-3">
            @foreach($orders as $order)
                <x-card wire:key="order-card-{{ $order->id }}">
                    <div class="space-y-3.5">
                        <!-- 1. Header: Order Number + Dot Status -->
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-900 truncate">
                                {{ $order->order_number }}
                            </span>
                            <x-status-dot :status="$order->status" />
                        </div>

                        <!-- 2. Customer (Primary Title) & Device -->
                        <div class="space-y-1 min-w-0">
                            <h3 class="text-[15px] font-bold text-slate-900 leading-snug truncate">
                                {{ $order->customer->name }}
                            </h3>
                            <p class="text-xs font-medium text-slate-600 truncate">
                                {{ trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '')) ?: '-' }}
                            </p>
                        </div>

                        <!-- 3. Complaints -->
                        <p class="text-xs text-slate-600 line-clamp-2 break-words leading-relaxed">
                            <span class="font-medium text-slate-700">Keluhan:</span>
                            <span>{{ $order->complaints ?: '-' }}</span>
                        </p>

                        <!-- 4. Action Buttons -->
                        <div
                            class="pt-3.5 border-t border-slate-100 grid {{ $order->customer->phone ? 'grid-cols-2' : 'grid-cols-1' }} gap-2">
                            @if($order->customer->phone)
                                <x-button
                                    href="https://wa.me/{{ $order->customer->formatted_phone }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    variant="success"
                                    aria-label="Chat WhatsApp {{ $order->customer->name }}"
                                    class="w-full px-3! whitespace-nowrap"
                                >
                                    <svg class="inline w-4 h-4 mr-1" aria-hidden="true"><use href="#orders-whatsapp"/></svg> WhatsApp
                                </x-button>
                            @endif
                            <x-button href="{{ route('orders.show', $order->id) }}" wire:navigate variant="primary"
                                iconRight="chevron-right" class="w-full px-3! whitespace-nowrap">
                                Kelola Servis
                            </x-button>
                        </div>
                    </div>
                </x-card>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    @endif
</div>