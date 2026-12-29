<div class="flex flex-col gap-6"
    x-data="{ showPrintBlockedModal: false, showEditWarningModal: false, showDeleteOrderModal: false, activeProofUrl: null }"
    @keydown.escape.window="activeProofUrl = null">
    <!-- Flash Success Notification -->
    @if (session()->has('success'))
        <div x-data="{ show: true }" x-show="show" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
            class="bg-emerald-50 border border-emerald-200/90 rounded-lg p-4 sm:p-5 flex items-start justify-between gap-3 shadow-2xs">
            <div class="flex items-start gap-3.5">
                <div
                    class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0 mt-0.5">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-emerald-950">Order Berhasil Diperbarui</h4>
                    <p class="text-xs text-emerald-800 mt-0.5 leading-relaxed">
                        {{ session('success') }}
                    </p>
                </div>
            </div>
            <button type="button" @click="show = false"
                class="p-1 rounded-lg text-emerald-600 hover:text-emerald-800 hover:bg-emerald-100 transition-colors cursor-pointer"
                title="Tutup pemberitahuan">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    @endif

    <!-- Top Bar / Header -->
    <div
        class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 bg-white p-4 sm:p-5 rounded-lg border border-slate-200/80 shadow-2xs">
        <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 min-w-0">
            <div class="flex items-center gap-2 min-w-0">
                <div x-data="{ copied: false }"
                    @click="navigator.clipboard.writeText('{{ $order->order_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="group inline-flex items-center gap-2 cursor-pointer select-all min-w-0"
                    title="Klik untuk menyalin nomor order">
                    <h1
                        class="text-base sm:text-lg font-bold text-slate-900 tracking-tight leading-none group-hover:text-primary-600 transition-colors truncate">
                        Order {{ $order->order_number }}
                    </h1>
                    <span
                        class="inline-flex items-center justify-center p-1.5 rounded-lg text-slate-400 group-hover:text-primary-600 group-hover:bg-primary-50 transition-all shrink-0">
                        <i x-show="!copied" data-lucide="copy" class="w-4 h-4"></i>
                        <i x-show="copied" x-cloak data-lucide="check" class="w-4 h-4 text-emerald-600"></i>
                    </span>
                    <span x-show="copied" x-cloak x-transition
                        class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md shrink-0">
                        Tersalin
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <span class="hidden sm:inline text-slate-300 font-light select-none leading-none">•</span>

                <span class="text-xs sm:text-sm text-slate-500 font-normal leading-none">
                    {{ $order->created_at->isoFormat('D MMMM Y, HH:mm') }} WIB
                </span>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="grid grid-cols-2 sm:flex sm:flex-wrap sm:items-center gap-2 w-full xl:w-auto">
            <!-- Public Tracking Link -->
            @if (Route::has('tracking.show'))
                <a href="{{ route('tracking.show', $order->order_number) }}" target="_blank"
                    class="h-10 px-3.5 sm:px-4 text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0"
                    title="Buka halaman tracking pelanggan">
                    <i data-lucide="external-link" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <span class="sm:hidden">Tracking</span>
                    <span class="hidden sm:inline">Tracking Pelanggan</span>
                </a>
            @endif

            <!-- WhatsApp Update Link -->
            @if ($order->customer && $order->customer->whatsapp_number)
                @php
                    $trackingUrl = route('tracking.show', $order->order_number);
                    $waTemplate = (string) ($order->store?->getSetting('whatsapp_template') ?: \App\Livewire\Store\StoreSettings::DEFAULT_WHATSAPP_TEMPLATE);
                    $waDeviceLabel = trim(($order->device?->brand ?? '') . ' ' . ($order->device?->model ?? '') . ($order->device?->variant ? ' (' . $order->device->variant . ')' : '')) ?: '-';
                    $waText = strtr($waTemplate, [
                        '{nama_pelanggan}' => $order->customer->name,
                        '{perangkat}' => $waDeviceLabel,
                        '{no_order}' => $order->order_number,
                        '{status}' => $statusLabels[$order->status] ?? $order->status,
                        '{total_biaya}' => 'Rp ' . number_format((float) $order->total_cost, 0, ',', '.'),
                        '{sisa_tagihan}' => 'Rp ' . number_format((float) $order->remaining_balance, 0, ',', '.'),
                        '{link_tracking}' => $trackingUrl,
                        '{nama_toko}' => $order->store?->name ?? config('app.name', 'SEMAPON'),
                    ]);
                    $waLink = "https://wa.me/{$order->customer->whatsapp_number}?text=" . rawurlencode($waText);
                @endphp
                <a href="{{ $waLink }}" target="_blank"
                    class="h-10 px-3.5 sm:px-4 text-xs sm:text-sm font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/90 rounded-lg transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0">
                    <x-whatsapp-icon class="w-4 h-4 shrink-0" />
                    <span>Kirim WA</span>
                </a>
            @endif

            <!-- Print Intake / Tanda Terima Link -->
            @if (Route::has('orders.print'))
                <a href="{{ route('orders.print', ['id' => $order->id, 'type' => 'intake']) }}" target="_blank"
                    class="h-10 px-3.5 sm:px-4 text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0"
                    title="Cetak tanda terima penyerahan unit untuk pelanggan">
                    <i data-lucide="file-text" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <span>Tanda Terima</span>
                </a>
            @endif

            <!-- Print Receipt Link -->
            @if (Route::has('orders.print'))
                @php
                    $isWaPresent = $order->customer && !empty($order->customer->whatsapp_number);
                    $colSpanClass = $isWaPresent ? 'col-span-1' : 'col-span-2 sm:col-span-1';
                @endphp
                @if ($order->items->isNotEmpty())
                    <a href="{{ route('orders.print', ['id' => $order->id, 'type' => 'receipt']) }}" target="_blank"
                        class="{{ $colSpanClass }} h-10 px-4 text-xs sm:text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-xs transition-colors inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0">
                        <i data-lucide="printer" class="w-4 h-4 shrink-0"></i>
                        <span>Cetak Nota</span>
                    </a>
                @else
                    <button type="button" @click="showPrintBlockedModal = true"
                        class="{{ $colSpanClass }} h-10 px-4 text-xs sm:text-sm font-semibold text-slate-400 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap shrink-0"
                        title="Klik untuk info: Rincian jasa & sparepart masih kosong">
                        <i data-lucide="printer" class="w-4 h-4 text-slate-400 shrink-0"></i>
                        <span>Cetak Nota</span>
                    </button>
                @endif
            @endif
        </div>
    </div>

    <!-- Dynamic Status & Workflow Control Panel -->
    <div
        class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-lg shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                <i data-lucide="activity" class="w-5 h-5"></i>
            </div>
            <div class="flex flex-col justify-center gap-1">
                <span class="text-xs font-normal text-slate-500 leading-tight">Status Pengerjaan Saat Ini</span>
                @php
                    $statusLabel = $statusLabels[$order->status] ?? ($statusOptions[$order->status]['badge'] ?? ucfirst(str_replace('_', ' ', $order->status)));
                    $currentStatusDotColors = [
                        'received' => 'bg-blue-600',
                        'diagnosing' => 'bg-purple-600',
                        'waiting_approval' => 'bg-amber-500',
                        'in_progress' => 'bg-indigo-600',
                        'waiting_parts' => 'bg-orange-500',
                        'testing' => 'bg-violet-600',
                        'ready_for_pickup' => 'bg-sky-500',
                        'completed' => 'bg-emerald-500',
                        'picked_up' => 'bg-slate-700',
                        'unrepairable' => 'bg-rose-600',
                        'cancelled' => 'bg-rose-500',
                        'pending' => 'bg-amber-500',
                    ];
                    $currentDotClass = $currentStatusDotColors[$order->status] ?? 'bg-slate-400';
                @endphp
                <div class="inline-flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $currentDotClass }}"></span>
                    <span
                        class="text-sm sm:text-base font-semibold text-slate-900 leading-tight">{{ $statusLabel }}</span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            @if ($isTechnician && $isCurrentStatusTerminal)
                <span
                    class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 h-10 px-3.5 text-xs font-medium text-slate-500 bg-slate-50 border border-slate-200 rounded-lg">
                    <i data-lucide="lock" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
                    <span>Status akhir (terkunci)</span>
                </span>
            @else
                <button type="button" wire:click="openUpdateStatusModal"
                    class="w-full sm:w-auto h-10 px-4 text-xs sm:text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-2xs transition-all active:scale-95 cursor-pointer inline-flex items-center justify-center whitespace-nowrap shrink-0 gap-1.5">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                    <span>Perbarui Status</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Kelola Order (Edit & Hapus) - Mobile Only (Tampil di bawah section status) -->
    @if (!$isTechnician)
        <div class="lg:hidden bg-white p-4 sm:p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-3">
            <div class="pb-2.5 border-b border-slate-100">
                <h3 class="text-base font-semibold text-slate-900">Kelola Order</h3>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" @click="showEditWarningModal = true"
                    class="w-full h-10 px-3 text-xs sm:text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center whitespace-nowrap cursor-pointer gap-2">
                    <i data-lucide="edit-3" class="w-4 h-4 text-slate-500"></i>
                    <span>Edit Order</span>
                </button>

                <button type="button" @click="showDeleteOrderModal = true"
                    class="w-full h-10 px-3 text-xs sm:text-sm font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center whitespace-nowrap cursor-pointer gap-2">
                    <i data-lucide="trash-2" class="w-4 h-4 text-rose-600"></i>
                    <span>Hapus Order</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left 1 Col: Customer & Device Overview -->
        <div class="flex flex-col gap-6">
            <!-- Customer Card -->
            <div class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-semibold text-slate-900">Data Pelanggan</h3>
                    @if (!$isTechnician && $order->customer)
                        <a href="{{ route('customers.show', $order->customer->id) }}"
                            class="text-xs font-semibold text-primary-600 hover:text-primary-700 hover:underline">
                            Lihat Detail
                        </a>
                    @endif
                </div>

                @if ($order->customer)
                    <dl class="space-y-3.5">
                        <div>
                            <dt class="text-xs font-normal text-slate-500">Nama Pelanggan</dt>
                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                {{ $order->customer->name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-normal text-slate-500">No. WhatsApp / HP</dt>
                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words">
                                @if ($order->customer->phone)
                                    <a href="https://wa.me/{{ $order->customer->formatted_phone }}" target="_blank"
                                        class="text-slate-900 hover:text-emerald-700 hover:underline inline-flex items-center gap-1.5 group"
                                        title="Buka WhatsApp">
                                        <x-whatsapp-icon
                                            class="w-4 h-4 text-emerald-600 group-hover:text-emerald-700 shrink-0" />
                                        <span>{{ $order->customer->phone }}</span>
                                    </a>
                                @else
                                    <span class="text-slate-400 font-normal">Tidak tersedia</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-normal text-slate-500">Alamat Pelanggan</dt>
                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                {{ $order->customer->address ?: '-' }}
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-slate-500">Pelanggan Umum (Tanpa Akun)</p>
                @endif
            </div>

            <!-- Customer Complaint Card -->
            <div x-data="{ open: true }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                <button type="button" @click="open = !open" :aria-expanded="open"
                    class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                    :class="{ 'pb-3 border-b border-slate-100': open }">
                    <h3 class="text-base font-semibold text-slate-900">Keluhan Pelanggan</h3>
                    <span
                        class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                        <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </button>
                <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0" class="pt-4">
                    <p class="text-sm font-normal text-slate-700 leading-relaxed break-words">
                        {{ $order->complaints ?: ($order->complaint ?: 'Tidak ada catatan keluhan khusus.') }}
                    </p>
                </div>
            </div>

            <!-- Device Details Card -->
            <div x-data="{ open: true }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                <button type="button" @click="open = !open" :aria-expanded="open"
                    class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                    :class="{ 'pb-3 border-b border-slate-100': open }">
                    <h3 class="text-base font-semibold text-slate-900">Data Perangkat</h3>
                    <span
                        class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                        <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }"
                            xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </span>
                </button>

                @php
                    $deviceImei = $order->device?->imei ?: ($order->device?->serial_number ?: $order->device?->imei_or_serial);
                    $devicePasscode = $order->passcode ?: ($order->device?->passcode ?: $order->device?->security_code);
                @endphp

                <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0" class="pt-4">
                    <dl class="space-y-3.5">
                        <div>
                            <dt class="text-xs font-normal text-slate-500">Merek / Brand</dt>
                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                {{ $order->device?->brand ?: '-' }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-normal text-slate-500">Model / Tipe HP</dt>
                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                {{ $order->device?->model ?: '-' }}
                            </dd>
                        </div>
                        @if ($deviceImei)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Nomor IMEI / SN</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-all">
                                    {{ $deviceImei }}
                                </dd>
                            </div>
                        @endif
                        @if ($devicePasscode)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Pola / PIN / Sandi Layar</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $devicePasscode }}
                                </dd>
                            </div>
                        @endif
                        @if ($order->device?->color)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Warna Unit</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $order->device->color }}
                                </dd>
                            </div>
                        @endif
                        @if ($order->device?->variant)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Varian (RAM / Internal)</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $order->device->variant }}
                                </dd>
                            </div>
                        @endif
                        @if ($order->device?->specs)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Spesifikasi Lainnya</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $order->device->specs }}
                                </dd>
                            </div>
                        @endif
                        @if ($order->accessories_included || $order->accessories_brought)
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Kelengkapan yang Dititipkan</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $order->accessories_included ?: $order->accessories_brought }}
                                </dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Physical Condition Card -->
            @php
                $physicalCond = $order->physical_condition ?? [];
                $physicalLabels = [
                    'screen_condition' => 'Kaca Layar',
                    'lcd_condition' => 'Tampilan LCD',
                    'body_condition' => 'Kondisi Bodi / Backdoor',
                    'camera_condition' => 'Kamera Depan/Belakang',
                    'buttons_condition' => 'Tombol Fisik',
                    'charging_condition' => 'Port Charger',
                ];
                $isAssoc = is_array($physicalCond) && array_keys($physicalCond) !== range(0, count($physicalCond) - 1);
            @endphp
            @if (is_array($physicalCond) && count($physicalCond) > 0)
                <div x-data="{ open: false }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                        class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                        :class="{ 'pb-3 border-b border-slate-100': open }">
                        <h3 class="text-base font-semibold text-slate-900">Kondisi Fisik Awal</h3>
                        <span
                            class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </span>
                    </button>
                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0" class="pt-4">
                        <dl class="space-y-3.5">
                            @if ($isAssoc)
                                @foreach ($physicalCond as $itemKey => $itemVal)
                                    @if (!empty($itemVal))
                                        <div>
                                            <dt class="text-xs font-normal text-slate-500">
                                                {{ $physicalLabels[$itemKey] ?? ucwords(str_replace('_', ' ', $itemKey)) }}
                                            </dt>
                                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                                {{ $itemVal }}
                                            </dd>
                                        </div>
                                    @endif
                                @endforeach
                            @else
                                @foreach ($physicalCond as $idx => $itemVal)
                                    @if (!empty($itemVal))
                                        <div>
                                            <dt class="text-xs font-normal text-slate-500">
                                                {{ count($physicalCond) > 1 ? 'Kondisi ' . ($idx + 1) : 'Kondisi Fisik' }}
                                            </dt>
                                            <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                                {{ $itemVal }}
                                            </dd>
                                        </div>
                                    @endif
                                @endforeach
                            @endif
                        </dl>
                    </div>
                </div>
            @elseif (is_array($order->physical_condition_checklist) && count($order->physical_condition_checklist) > 0)
                <div x-data="{ open: false }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                    <button type="button" @click="open = !open" :aria-expanded="open"
                        class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                        :class="{ 'pb-3 border-b border-slate-100': open }">
                        <h3 class="text-base font-semibold text-slate-900">Kondisi Fisik Awal</h3>
                        <span
                            class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </span>
                    </button>
                    <div x-show="open" x-cloak x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0" class="pt-4">
                        <dl class="space-y-3.5">
                            @php
                                $checklistLabels = [
                                    'power_on' => 'Nyala Normal',
                                    'lcd_touchscreen' => 'Layar / LCD',
                                    'charging' => 'Pengisian Daya',
                                    'camera' => 'Kamera',
                                    'speaker_mic' => 'Speaker / Mic',
                                    'wifi_bluetooth' => 'WiFi / BT',
                                    'buttons' => 'Tombol Fisik',
                                    'body_casing' => 'Fisik / Casing',
                                ];
                            @endphp
                            @foreach ($order->physical_condition_checklist as $k => $val)
                                <div>
                                    <dt class="text-xs font-normal text-slate-500">
                                        {{ $checklistLabels[$k] ?? ucwords(str_replace('_', ' ', $k)) }}
                                    </dt>
                                    <dd class="mt-0.5 text-sm font-medium break-words">
                                        @if ($val)
                                            <span class="text-emerald-700">✓ Normal / Baik</span>
                                        @else
                                            <span class="text-rose-600">✕ Bermasalah / Rusak</span>
                                        @endif
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </div>
            @endif

            {{-- Foto Kondisi Fisik Unit Card --}}
            @if (is_array($order->photos) && count($order->photos) > 0)
                <div x-data="{ activePhotoUrl: null }" @keydown.escape.window="activePhotoUrl = null"
                    class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-semibold text-slate-900">Foto Kondisi Fisik Unit</h3>
                        <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                            {{ count($order->photos) }} Foto
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach ($order->photos as $photo)
                            @php
                                $photoUrl = asset('storage/' . $photo);
                            @endphp
                            <button type="button" @click="activePhotoUrl = '{{ $photoUrl }}'"
                                class="block rounded-lg overflow-hidden border border-slate-200 aspect-square group bg-slate-50 relative hover:border-primary-400 hover:shadow-xs transition-all cursor-pointer text-left focus:outline-none focus:ring-2 focus:ring-primary-500">
                                <img src="{{ $photoUrl }}" alt="Foto Fisik Unit"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" />
                                <div
                                    class="absolute inset-0 bg-slate-900/0 group-hover:bg-slate-900/25 transition-colors flex items-center justify-center">
                                    <i data-lucide="zoom-in"
                                        class="w-5 h-5 text-white opacity-0 group-hover:opacity-100 transition-opacity drop-shadow"></i>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    {{-- Modal Preview Foto --}}
                    <div x-show="activePhotoUrl !== null" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog"
                        aria-modal="true">
                        <!-- Backdrop -->
                        <div x-show="activePhotoUrl !== null" x-transition:enter="ease-out duration-200"
                            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-950/80 transition-opacity"
                            @click="activePhotoUrl = null"></div>

                        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                            <div x-show="activePhotoUrl !== null" x-transition:enter="ease-out duration-200"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all max-w-3xl w-full border border-slate-800/20"
                                @click.away="activePhotoUrl = null">
                                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-white">
                                    <div class="flex items-center gap-2">
                                        <i data-lucide="image" class="w-4 h-4 text-slate-500"></i>
                                        <h3 class="text-base font-semibold text-slate-900">Foto Kondisi Fisik Unit</h3>
                                    </div>
                                    <button type="button" @click="activePhotoUrl = null"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                                        aria-label="Tutup">
                                        <i data-lucide="x" class="w-4 h-4"></i>
                                    </button>
                                </div>
                                <div
                                    class="p-3 sm:p-4 bg-slate-900 flex items-center justify-center min-h-[300px] max-h-[70vh] overflow-hidden">
                                    <img :src="activePhotoUrl" alt="Foto Fisik Unit"
                                        class="max-w-full max-h-[65vh] object-contain rounded-lg shadow-md" />
                                </div>
                                <div
                                    class="flex items-center justify-end gap-2 px-5 py-3.5 border-t border-slate-100 bg-white">
                                    <a :href="activePhotoUrl" target="_blank"
                                        class="h-10 px-4 inline-flex items-center justify-center gap-1.5 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors"
                                        title="Buka gambar di tab baru">
                                        <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
                                        <span>Buka Asli</span>
                                    </a>
                                    <button type="button" @click="activePhotoUrl = null"
                                        class="h-10 px-4 inline-flex items-center justify-center text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer">
                                        Tutup
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Technician Card -->
            <div class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-3">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-semibold text-slate-900">Teknisi Bertugas</h3>
                    @if (!$isTechnician)
                        <button type="button" wire:click="$set('showAssignTechModal', true)"
                            class="text-xs font-semibold text-primary-600 hover:text-primary-700 hover:underline cursor-pointer">
                            Ganti Teknisi
                        </button>
                    @endif
                </div>

                @if ($order->technician)
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-semibold text-sm shrink-0">
                            {{ strtoupper(substr($order->technician->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-medium text-slate-900 truncate">{{ $order->technician->name }}</h2>
                            <p class="text-xs text-slate-500 truncate">{{ $order->technician->email }}</p>
                        </div>
                    </div>
                @else
                    <div
                        class="py-3 px-3.5 rounded-lg bg-slate-50 border border-dashed border-slate-200 text-center text-slate-500 text-sm">
                        Belum ada teknisi yang ditugaskan.
                    </div>
                @endif
            </div>

            <!-- Kelola Order (Edit & Hapus) - Desktop Only -->
            @if (!$isTechnician)
                <div class="hidden lg:block bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-4">
                    <div class="pb-3 border-b border-slate-100">
                        <h3 class="text-base font-semibold text-slate-900">Kelola Order</h3>
                    </div>

                    <div class="flex flex-col gap-2.5">
                        <button type="button" @click="showEditWarningModal = true"
                            class="w-full h-10 px-4 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center whitespace-nowrap cursor-pointer gap-2">
                            <i data-lucide="edit-3" class="w-4 h-4 text-slate-400"></i>
                            <span>Edit Order</span>
                        </button>

                        <button type="button" @click="showDeleteOrderModal = true"
                            class="w-full h-10 px-4 text-sm font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200/80 rounded-lg transition-colors inline-flex items-center justify-center whitespace-nowrap cursor-pointer gap-2">
                            <i data-lucide="trash-2" class="w-4 h-4 text-rose-600"></i>
                            <span>Hapus Order</span>
                        </button>
                    </div>
                </div>
            @endif
        </div>

        <!-- Right 2 Cols: Services & Cost Breakdown, Timeline -->
        <div class="lg:col-span-2 flex flex-col gap-6">
            <!-- Billing & Items Card -->
            <div class="bg-white p-5 sm:p-6 rounded-lg border border-slate-200/80 shadow-2xs space-y-6">
                @php
                    $serviceItems = $order->items->whereNull('service_order_part_id');
                    $sparepartItems = $order->items->whereNotNull('service_order_part_id');
                    $hasItems = $order->items->isNotEmpty();
                    $itemGroups = collect([
                        [
                            'title' => 'Layanan / Jasa',
                            'colLabel' => 'Item Layanan',
                            'items' => $serviceItems,
                            'isSparepart' => false,
                        ],
                        [
                            'title' => 'Sparepart',
                            'colLabel' => 'Item Sparepart',
                            'items' => $sparepartItems,
                            'isSparepart' => true,
                        ],
                    ])->filter(fn($group) => $group['items']->isNotEmpty());
                @endphp

                <div class="flex items-center justify-between gap-3 pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-base font-semibold text-slate-900">Rincian Biaya</h2>
                        @if ($hasItems && $order->payment_status)
                            <x-badge :status="$order->payment_status" size="sm" tinted />
                        @endif
                    </div>
                    <button type="button" wire:click="openAddItemModal"
                        class="h-10 px-4 text-xs sm:text-sm font-semibold rounded-lg transition-colors inline-flex items-center justify-center whitespace-nowrap shrink-0 cursor-pointer gap-1.5 {{ !$hasItems || $isTechnician ? 'text-white bg-primary-600 hover:bg-primary-700 shadow-xs' : 'text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 shadow-2xs' }}">
                        <i data-lucide="plus"
                            class="w-4 h-4 shrink-0 {{ !$hasItems || $isTechnician ? 'text-white' : 'text-slate-500' }}"></i>
                        <span>Tambah Biaya</span>
                    </button>
                </div>

                <!-- Items Tables (Separated: Layanan & Sparepart) -->
                @if (!$hasItems)
                    <div
                        class="py-10 px-4 text-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 space-y-2">
                        <div
                            class="w-10 h-10 rounded-lg bg-white border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto shadow-2xs">
                            <i data-lucide="receipt" class="w-5 h-5"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-800">Belum ada rincian biaya</p>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto">
                            Tambahkan jasa perbaikan atau sparepart yang digunakan melalui tombol <strong>Tambah
                                Biaya</strong> di atas.
                        </p>
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($itemGroups as $group)
                            <div class="space-y-2.5">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-semibold text-slate-800">{{ $group['title'] }}</h3>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-xs font-medium">
                                        {{ $group['items']->count() }}
                                    </span>
                                </div>

                                <div class="overflow-x-auto rounded-lg border border-slate-200/80">
                                    <table class="w-full text-left text-sm tabular-nums">
                                        <thead
                                            class="bg-slate-50/80 text-slate-500 uppercase text-xs font-semibold tracking-wider border-b border-slate-200/70">
                                            <tr>
                                                <th class="py-3 px-4">{{ $group['colLabel'] }}</th>
                                                @if ($group['isSparepart'])
                                                    <th class="py-3 px-3 text-center w-24">Qty</th>
                                                @endif
                                                <th class="py-3 px-4 text-right w-40">Biaya</th>
                                                <th class="py-3 px-3 text-center w-14">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($group['items'] as $item)
                                                @php
                                                    $deleteItemPrompt = $item->orderPart?->product
                                                        ? 'Hapus item ini dan kembalikan stok sparepart ke inventaris?'
                                                        : "Hapus '{$item->name}' dari rincian biaya servis?";
                                                @endphp
                                                <tr wire:key="order-item-{{ $item->id }}"
                                                    class="hover:bg-slate-50/60 transition-colors">
                                                    <td class="py-3.5 px-4 font-medium text-slate-800">
                                                        {{ $item->name }}
                                                    </td>
                                                    @if ($group['isSparepart'])
                                                        <td class="py-3.5 px-3 text-center text-slate-600 whitespace-nowrap">
                                                            @if ($item->orderPart?->product)
                                                                {{ $item->orderPart->quantity }}
                                                                {{ $item->orderPart->product->unit ?? 'pcs' }}
                                                            @else
                                                                1 pcs
                                                            @endif
                                                        </td>
                                                    @endif
                                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                                        <div class="font-semibold text-slate-900">
                                                            Rp {{ number_format($item->price, 0, ',', '.') }}
                                                        </div>
                                                        @if ($group['isSparepart'] && ($item->orderPart?->quantity ?? 1) > 1)
                                                            <div class="text-xs font-normal text-slate-400">
                                                                @ Rp
                                                                {{ number_format($item->price / $item->orderPart->quantity, 0, ',', '.') }}
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="py-3.5 px-3 text-center">
                                                        <button type="button" data-item-id="{{ $item->id }}"
                                                            data-confirm-text="{{ $deleteItemPrompt }}" @click="
                                                                                                                            const itemId = $el.dataset.itemId;
                                                                                                                            const confirmText = $el.dataset.confirmText;
                                                                                                                            Swal.fire({
                                                                                                                                title: 'Hapus Item Biaya?',
                                                                                                                                text: confirmText,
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
                                                                                                                                    $wire.removeItem(itemId);
                                                                                                                                }
                                                                                                                            });
                                                                                                                        "
                                                            class="w-8 h-8 rounded-lg inline-flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                            title="Hapus item">
                                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- Cost Summary Footer -->
                @if ($hasItems)
                    <div class="bg-slate-50/80 p-5 rounded-lg border border-slate-200/80 space-y-3 text-sm tabular-nums">
                        @if ($serviceItems->isNotEmpty() && $sparepartItems->isNotEmpty())
                            <div class="space-y-2 pb-3 border-b border-slate-200/70 text-slate-600">
                                <div class="flex justify-between items-center gap-4">
                                    <span>Subtotal Layanan / Jasa</span>
                                    <span class="font-medium text-slate-800 whitespace-nowrap shrink-0">Rp
                                        {{ number_format($serviceItems->sum('price'), 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center gap-4">
                                    <span>Subtotal Sparepart</span>
                                    <span class="font-medium text-slate-800 whitespace-nowrap shrink-0">Rp
                                        {{ number_format($sparepartItems->sum('price'), 0, ',', '.') }}</span>
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-between items-center gap-4 text-slate-700">
                            <span class="font-medium">Total Biaya Servis</span>
                            <span class="font-semibold text-slate-900 text-base whitespace-nowrap shrink-0">
                                Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                            </span>
                        </div>

                        @if (($order->paid_amount ?? 0) > 0)
                            <div class="space-y-2">
                                <div class="flex justify-between items-center gap-4 text-slate-700">
                                    <span class="font-medium">Pembayaran Diterima</span>
                                    <span class="font-semibold text-emerald-700 whitespace-nowrap shrink-0">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                                </div>
                                @if ($order->payments->isNotEmpty())
                                    <div class="bg-white border border-slate-200/70 rounded-lg p-3 space-y-1.5 text-xs">
                                        <div class="font-semibold text-slate-500 uppercase tracking-wider text-2xs mb-1">Riwayat
                                            Pembayaran</div>
                                        @foreach ($order->payments as $pmt)
                                            <div wire:key="summary-pmt-{{ $pmt->id }}"
                                                class="flex items-center justify-between gap-3 text-slate-600 {{ $pmt->status === 'void' ? 'opacity-60' : '' }}">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <span class="text-slate-400 shrink-0">{{ $pmt->created_at->format('d/m/Y') }}</span>
                                                    <span
                                                        class="font-medium text-slate-700 truncate {{ $pmt->status === 'void' ? 'line-through' : '' }}">{{ $pmt->notes ?: ($pmt->type === 'dp' ? 'Uang Muka (DP)' : 'Pembayaran') }}</span>
                                                    <span
                                                        class="text-2xs px-1.5 py-0.5 bg-slate-100 text-slate-600 rounded font-medium uppercase shrink-0">{{ $paymentMethods[$pmt->payment_method]['short'] ?? $pmt->payment_method }}</span>
                                                    @if ($pmt->status === 'void')
                                                        <span
                                                            class="text-2xs px-1.5 py-0.5 bg-rose-50 text-rose-600 border border-rose-200/80 rounded font-medium shrink-0">Dibatalkan</span>
                                                    @elseif ($pmt->proof_path)
                                                        <button type="button"
                                                            @click="activeProofUrl = '{{ asset('storage/' . $pmt->proof_path) }}'"
                                                            class="inline-flex items-center gap-1 text-2xs font-semibold text-primary-600 hover:text-primary-700 hover:underline shrink-0 cursor-pointer"
                                                            title="Lihat bukti pembayaran">
                                                            <i data-lucide="image" class="w-3 h-3"></i>
                                                            <span>Bukti</span>
                                                        </button>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-2 shrink-0">
                                                    <span
                                                        class="font-semibold {{ $pmt->status === 'void' ? 'line-through text-slate-400' : 'text-emerald-600' }}">
                                                        +Rp {{ number_format($pmt->amount, 0, ',', '.') }}
                                                    </span>
                                                    @if (!$isTechnician && $pmt->status === 'success')
                                                        <div class="inline-flex items-center gap-0.5">
                                                            <button type="button" wire:click="editPayment('{{ $pmt->id }}')"
                                                                class="p-1 rounded text-slate-400 hover:text-primary-600 hover:bg-primary-50 transition-colors cursor-pointer"
                                                                title="Edit pembayaran">
                                                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                                            </button>
                                                            <button type="button" data-payment-id="{{ $pmt->id }}"
                                                                data-payment-amount="Rp {{ number_format($pmt->amount, 0, ',', '.') }}"
                                                                @click="
                                                                                                                                                                        const paymentId = $el.dataset.paymentId;
                                                                                                                                                                        const paymentAmount = $el.dataset.paymentAmount;
                                                                                                                                                                        Swal.fire({
                                                                                                                                                                            title: 'Batalkan Pembayaran?',
                                                                                                                                                                            text: 'Batalkan pembayaran sebesar ' + paymentAmount + '? Saldo tagihan order akan disesuaikan kembali.',
                                                                                                                                                                            icon: 'warning',
                                                                                                                                                                            showCancelButton: true,
                                                                                                                                                                            confirmButtonColor: '#e11d48',
                                                                                                                                                                            cancelButtonColor: '#64748b',
                                                                                                                                                                            confirmButtonText: 'Ya, Batalkan',
                                                                                                                                                                            cancelButtonText: 'Batal',
                                                                                                                                                                            reverseButtons: true,
                                                                                                                                                                            customClass: {
                                                                                                                                                                                popup: 'rounded-2xl shadow-xl',
                                                                                                                                                                                confirmButton: 'rounded-lg text-sm font-semibold px-4 py-2.5',
                                                                                                                                                                                cancelButton: 'rounded-lg text-sm font-semibold px-4 py-2.5'
                                                                                                                                                                            }
                                                                                                                                                                        }).then((result) => {
                                                                                                                                                                            if (result.isConfirmed) {
                                                                                                                                                                                $wire.voidPayment(paymentId);
                                                                                                                                                                            }
                                                                                                                                                                        });
                                                                                                                                                                    "
                                                                class="p-1 rounded text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors cursor-pointer"
                                                                title="Batalkan pembayaran">
                                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                                            </button>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div
                            class="flex justify-between items-center gap-4 text-slate-900 pt-3 border-t border-slate-200/80">
                            <span class="font-bold">Sisa Tagihan</span>
                            <span
                                class="font-bold text-base whitespace-nowrap shrink-0 {{ $order->remaining_balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $order->remaining_balance > 0 ? 'Rp ' . number_format($order->remaining_balance, 0, ',', '.') : 'Lunas (Rp 0)' }}
                            </span>
                        </div>

                        @if ($order->overpaid_amount > 0)
                            <div
                                class="flex justify-between items-center gap-4 text-slate-800 pt-3 border-t border-slate-200/80">
                                <span class="font-bold text-amber-700">Kembalian</span>
                                <span class="font-bold text-base text-amber-700 whitespace-nowrap shrink-0">
                                    Rp {{ number_format($order->overpaid_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif

                        @if ($order->warranty_days > 0)
                            <div class="text-xs text-slate-500 pt-1 flex items-center justify-between gap-4">
                                <span>Masa Garansi Toko</span>
                                <span class="font-medium text-slate-700">{{ $order->warranty_days }} Hari
                                    {{ $order->warranty_until ? '(s/d ' . \Carbon\Carbon::parse($order->warranty_until)->format('d M Y') . ')' : '' }}</span>
                            </div>
                        @endif

                        @if (!$isTechnician)
                            <div class="pt-3 border-t border-slate-200/80 flex flex-wrap items-center justify-end gap-2">
                                @if ($order->payments->isNotEmpty() || ($order->paid_amount ?? 0) > 0)
                                    <x-button type="button" variant="outline" icon="history"
                                        wire:click="$set('showPaymentHistoryModal', true)" class="w-full sm:w-auto">
                                        Riwayat Pembayaran
                                    </x-button>
                                @endif
                                <x-button type="button" variant="primary" icon="wallet" wire:click="openNewPaymentModal"
                                    class="w-full sm:w-auto">
                                    Catat Pembayaran
                                </x-button>
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- History Timeline Log -->
            <div class="bg-white p-5 sm:p-6 rounded-lg border border-slate-200/80 shadow-2xs space-y-5">
                <div class="pb-3.5 border-b border-slate-100">
                    <h2 class="text-base font-semibold text-slate-900">Riwayat & Log Aktivitas</h2>
                </div>

                @if ($order->histories->isNotEmpty())
                    <div
                        class="relative pl-7 space-y-7 before:absolute before:left-3 before:top-2.5 before:bottom-2.5 before:w-0.5 before:-translate-x-1/2 before:bg-slate-200">
                        @foreach ($order->histories->sortByDesc('created_at') as $history)
                            <div class="text-sm">
                                <div class="relative flex flex-wrap items-center justify-between gap-2 min-h-5">
                                    <div
                                        class="absolute -left-4 top-1/2 -translate-x-1/2 -translate-y-1/2 w-3 h-3 rounded-full bg-primary-600 border-2 border-white ring-2 ring-primary-100">
                                    </div>
                                    <span class="font-semibold text-slate-900 leading-snug">
                                        {{ $statusLabels[$history->to_status] ?? ucfirst(str_replace('_', ' ', $history->to_status)) }}
                                    </span>
                                    <span class="text-xs text-slate-400 whitespace-nowrap"
                                        title="{{ $history->created_at->isoFormat('D MMMM Y, HH:mm') }} WIB">
                                        {{ $history->user ? $history->user->name . ' • ' : '' }}{{ $history->created_at->diffForHumans() }}
                                    </span>
                                </div>
                                @if ($history->notes)
                                    <div
                                        class="mt-2.5 p-3.5 bg-slate-50 rounded-lg border border-slate-100 text-sm text-slate-700 leading-relaxed font-normal">
                                        {{ $history->notes }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-slate-500 text-center py-6">Belum ada catatan riwayat aktivitas.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal: Tambah Biaya -->
    @if ($showAddItemModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
            @keydown.escape.window="$wire.set('showAddItemModal', false)">
            <div class="bg-white rounded-lg shadow-xl max-w-xl w-full p-6 space-y-5 border border-slate-200"
                @click.outside="$wire.set('showAddItemModal', false)">
                <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                    <h2 class="text-lg font-bold text-slate-900">Tambah Biaya</h2>
                    <button type="button" wire:click="$set('showAddItemModal', false)"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                @php
                    $selectedCatalogService = $selected_service_id
                        ? $availableServices->firstWhere('id', $selected_service_id)
                        : null;
                @endphp

                <!-- 2 Tabs: Jasa & Sparepart -->
                <div class="grid grid-cols-2 gap-1.5 p-1.5 bg-slate-100 rounded-lg">
                    <button type="button" wire:click="setAddItemTab('service')"
                        class="h-11 px-4 rounded-lg text-sm font-semibold transition-all cursor-pointer inline-flex items-center justify-center gap-2 {{ $add_item_tab === 'service' ? 'bg-white text-primary-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <i data-lucide="wrench" class="w-4 h-4"></i>
                        <span>Jasa</span>
                    </button>
                    <button type="button" wire:click="setAddItemTab('sparepart')"
                        class="h-11 px-4 rounded-lg text-sm font-semibold transition-all cursor-pointer inline-flex items-center justify-center gap-2 {{ $add_item_tab === 'sparepart' ? 'bg-white text-primary-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                        <i data-lucide="cpu" class="w-4 h-4"></i>
                        <span>Sparepart</span>
                    </button>
                </div>

                <form wire:submit="addItem" class="space-y-4">
                    @if ($add_item_tab === 'service')
                        @if ($availableServices->isNotEmpty())
                            <div x-data="{ openCatalog: false }" @click.outside="openCatalog = false" class="relative">
                                <label class="block text-sm font-semibold text-slate-800 mb-2">
                                    Pilih dari Katalog Layanan
                                </label>
                                <button type="button" @click="openCatalog = !openCatalog"
                                    class="w-full flex items-center justify-between gap-2 px-4 py-3 rounded-lg border {{ $selectedCatalogService ? 'border-primary-500 bg-primary-50/40 text-primary-900 font-semibold' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300' }} text-sm transition-all cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden">
                                    <span class="truncate">
                                        @if ($selectedCatalogService)
                                            {{ $selectedCatalogService->name }} — Rp
                                            {{ number_format($selectedCatalogService->price, 0, ',', '.') }}
                                        @else
                                            Input Manual (Ketik Sendiri)
                                        @endif
                                    </span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                        :class="{ 'rotate-180': openCatalog }" xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>

                                <div x-show="openCatalog" x-cloak x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                    class="absolute left-0 right-0 mt-1.5 bg-white rounded-lg shadow-xl border border-slate-200 py-1.5 z-50 max-h-56 overflow-y-auto divide-y divide-slate-50">
                                    <button type="button" wire:click="selectCatalogService('')" @click="openCatalog = false"
                                        class="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left transition-colors cursor-pointer {{ !$selected_service_id ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-600 hover:bg-slate-50' }}">
                                        <span>Input Manual (Ketik Sendiri)</span>
                                        @if (!$selected_service_id)
                                            <svg class="w-4 h-4 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg"
                                                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                                stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M20 6 9 17l-5-5" />
                                            </svg>
                                        @endif
                                    </button>

                                    @foreach ($availableServices as $srv)
                                        <button type="button" wire:click="selectCatalogService('{{ $srv->id }}')"
                                            @click="openCatalog = false"
                                            class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-sm text-left transition-colors cursor-pointer {{ $selected_service_id === $srv->id ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                                            <span class="truncate">{{ $srv->name }}</span>
                                            <span
                                                class="shrink-0 font-semibold {{ $selected_service_id === $srv->id ? 'text-primary-700' : 'text-slate-500' }}">
                                                Rp {{ number_format($srv->price, 0, ',', '.') }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @else
                        <!-- Sparepart Selector (from Inventory) -->
                        <div x-data="{ openParts: false }" @click.outside="openParts = false" class="space-y-3">
                            <div class="relative">
                                <label class="block text-sm font-semibold text-slate-800 mb-2">
                                    Pilih Sparepart Inventaris <span class="text-rose-500">*</span>
                                </label>
                                <button type="button" @click="openParts = !openParts"
                                    class="w-full flex items-center justify-between gap-2 px-4 py-3 rounded-lg border {{ $selectedProduct ? 'border-primary-500 bg-primary-50/40 text-primary-900 font-semibold' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300' }} text-sm transition-all cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden">
                                    <span class="truncate">
                                        @if ($selectedProduct)
                                            {{ $selectedProduct->name }} — Sisa {{ $selectedProduct->stock }}
                                            {{ $selectedProduct->unit }}
                                        @else
                                            Pilih sparepart dari inventaris...
                                        @endif
                                    </span>
                                    <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                        :class="{ 'rotate-180': openParts }" xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </button>

                                <div x-show="openParts" x-cloak x-transition:enter="transition ease-out duration-100"
                                    x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                    x-transition:leave="transition ease-in duration-75"
                                    x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                    class="absolute left-0 right-0 mt-1.5 bg-white rounded-lg shadow-xl border border-slate-200 z-50 overflow-hidden">
                                    <div class="p-2 border-b border-slate-100 bg-slate-50/60">
                                        <input type="text" wire:model.live.debounce.250ms="part_search"
                                            placeholder="Cari nama sparepart atau SKU..."
                                            class="block w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden" />
                                    </div>

                                    <div class="max-h-56 overflow-y-auto p-1.5 space-y-0.5">
                                        @forelse ($availableProducts as $prod)
                                            <button type="button" wire:click="selectSparepart('{{ $prod->id }}')"
                                                @click="openParts = false"
                                                class="w-full rounded-lg px-3 py-2 text-left transition-colors cursor-pointer space-y-1 {{ $selected_product_id === $prod->id ? 'bg-primary-50 ring-1 ring-primary-200/80' : 'hover:bg-slate-50' }}">
                                                <div class="flex items-center justify-between gap-3">
                                                    <span
                                                        class="truncate text-sm font-semibold {{ $selected_product_id === $prod->id ? 'text-primary-800' : 'text-slate-800' }}">
                                                        {{ $prod->name }}
                                                    </span>
                                                    <span
                                                        class="shrink-0 text-sm font-semibold {{ $selected_product_id === $prod->id ? 'text-primary-700' : 'text-slate-900' }}">
                                                        {{ (float) $prod->sell_price > 0 ? 'Rp ' . number_format($prod->sell_price, 0, ',', '.') : 'Rp 0' }}
                                                    </span>
                                                </div>
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="truncate text-xs text-slate-400">
                                                        {{ $prod->sku ?: 'Tanpa SKU' }}
                                                    </span>
                                                    <span
                                                        class="shrink-0 inline-flex items-center px-1.5 py-0.5 rounded-md text-xs font-medium {{ $prod->isLowStock() ? 'bg-amber-50 text-amber-700 border border-amber-200/70' : 'bg-slate-100 text-slate-600' }}">
                                                        Sisa {{ $prod->stock }} {{ $prod->unit }}
                                                    </span>
                                                </div>
                                            </button>
                                        @empty
                                            <div class="px-3.5 py-4 text-center text-xs text-slate-400">
                                                Tidak ada sparepart tersedia yang cocok.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>

                            @if ($selectedProduct)
                                <div
                                    class="flex items-center justify-between gap-3 p-3.5 rounded-lg bg-slate-50 border border-slate-200/80 text-sm">
                                    <div class="min-w-0">
                                        <span class="font-semibold text-slate-800 block">Jumlah Pakai</span>
                                        <span class="text-xs text-emerald-600 font-medium">
                                            Stok inventaris berkurang {{ $part_quantity }} {{ $selectedProduct->unit }}
                                        </span>
                                    </div>
                                    <div
                                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white overflow-hidden shrink-0">
                                        <button type="button" wire:click="decrementPartQuantity" @disabled($part_quantity <= 1)
                                            class="w-9 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed font-semibold">
                                            −
                                        </button>
                                        <span class="w-10 text-center font-semibold text-slate-900 text-sm select-none">
                                            {{ $part_quantity }}
                                        </span>
                                        <button type="button" wire:click="incrementPartQuantity" @disabled($part_quantity >= $selectedProduct->stock)
                                            class="w-9 h-9 flex items-center justify-center text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed font-semibold">
                                            +
                                        </button>
                                    </div>
                                </div>
                            @endif

                            @error('selected_product_id')
                                <span class="text-rose-500 text-xs block">{{ $message }}</span>
                            @enderror
                            @error('part_quantity')
                                <span class="text-rose-500 text-xs block">{{ $message }}</span>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="modal_item_name" class="block text-sm font-semibold text-slate-800 mb-2">
                            {{ $add_item_tab === 'sparepart' ? 'Nama Sparepart di Nota' : 'Nama Jasa / Layanan' }} <span
                                class="text-rose-500">*</span>
                        </label>
                        <input id="modal_item_name" type="text" wire:model="item_name"
                            placeholder="{{ $add_item_tab === 'sparepart' ? 'Contoh: Baterai Original Samsung A52' : 'Contoh: Jasa Ganti Baterai / Flashing' }}"
                            class="block w-full rounded-lg border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all" />
                        @error('item_name')
                            <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label for="modal_item_price" class="block text-sm font-semibold text-slate-800 mb-2">
                            Nominal Biaya <span class="text-rose-500">*</span>
                        </label>
                        <div x-data="{
                                                    rawPrice: $wire.entangle('item_price'),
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
                                                }" class="relative">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">
                                Rp
                            </span>
                            <input id="modal_item_price" type="text" inputmode="numeric" :value="displayPrice"
                                @input="updatePrice($event)" placeholder="0"
                                class="block w-full rounded-lg border border-slate-200 pl-10 pr-4 py-3 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all" />
                        </div>
                        @error('item_price')
                            <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="$set('showAddItemModal', false)"
                            class="h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center whitespace-nowrap">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled"
                            class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="loader-circle" class="w-4 h-4 animate-spin" wire:loading
                                wire:target="addItem"></i>
                            <span>Simpan Biaya</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Record Payment -->
    @if ($showPaymentHistoryModal)
        <div wire:key="modal-payment-history"
            @keydown.escape.window="if (activeProofUrl === null) { $wire.set('showPaymentHistoryModal', false) }"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            wire:click.self="$set('showPaymentHistoryModal', false)">
            <div class="w-full max-w-lg bg-white rounded-lg shadow-xl border border-slate-200 overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Riwayat Pembayaran Sebelumnya</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Total diterima: <span
                                class="font-semibold text-emerald-700 tabular-nums">Rp
                                {{ number_format($order->paid_amount, 0, ',', '.') }}</span></p>
                    </div>
                    <button type="button" wire:click="$set('showPaymentHistoryModal', false)"
                        class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div
                    class="p-5 space-y-2.5 max-h-[60vh] overflow-y-auto overscroll-contain divide-y divide-slate-100 tabular-nums">
                    @forelse ($order->payments as $pmt)
                        <div
                            class="pt-3 first:pt-0 flex items-center justify-between gap-3 text-xs {{ $pmt->status === 'void' ? 'opacity-60' : '' }}">
                            <div class="space-y-0.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="font-semibold text-slate-800">{{ $pmt->created_at->format('d/m/Y H:i') }}</span>
                                    <span
                                        class="px-1.5 py-0.5 rounded text-2xs font-medium uppercase bg-slate-100 text-slate-700">{{ $paymentMethods[$pmt->payment_method]['short'] ?? $pmt->payment_method }}</span>
                                    @if ($pmt->type === 'dp')
                                        <span
                                            class="px-1.5 py-0.5 rounded text-2xs font-medium bg-amber-100 text-amber-800">DP</span>
                                    @endif
                                    @if ($pmt->status === 'void')
                                        <span
                                            class="px-1.5 py-0.5 rounded text-2xs font-medium bg-rose-50 text-rose-600 border border-rose-200/80">Dibatalkan</span>
                                    @endif
                                </div>
                                <div class="text-slate-500 truncate {{ $pmt->status === 'void' ? 'line-through' : '' }}">
                                    {{ $pmt->notes ?: ($pmt->type === 'dp' ? 'Uang Muka (DP)' : 'Tanpa keterangan') }}
                                    @if ($pmt->user)
                                        <span class="text-slate-400"> • Kasir: {{ $pmt->user->name }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if ($pmt->proof_path && $pmt->status === 'success')
                                    <button type="button" @click="activeProofUrl = '{{ asset('storage/' . $pmt->proof_path) }}'"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-white border border-slate-200 hover:bg-slate-50 text-xs font-medium text-slate-700 transition-colors cursor-pointer"
                                        title="Lihat bukti pembayaran">
                                        <i data-lucide="image" class="w-3.5 h-3.5 text-slate-400"></i>
                                        <span>Bukti</span>
                                    </button>
                                @endif
                                <span
                                    class="font-semibold whitespace-nowrap {{ $pmt->status === 'void' ? 'line-through text-slate-400' : 'text-emerald-600' }}">+Rp
                                    {{ number_format($pmt->amount, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="flex items-center justify-between text-xs">
                            <div class="space-y-0.5">
                                <span class="font-semibold text-slate-800">Pembayaran Awal / DP</span>
                                <div class="text-slate-500">Tercatat saat pembuatan order</div>
                            </div>
                            <span class="font-semibold text-emerald-600">+Rp
                                {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                        </div>
                    @endforelse
                </div>

                <div class="px-5 py-3.5 border-t border-slate-100 flex justify-end">
                    <x-button type="button" variant="secondary" wire:click="$set('showPaymentHistoryModal', false)">
                        Tutup
                    </x-button>
                </div>
            </div>
        </div>
    @endif

    @if ($showPaymentModal)
        <div wire:key="modal-record-payment" class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4"
            @keydown.escape.window="if (activeProofUrl === null) { $wire.set('showPaymentModal', false) }">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col border border-slate-200 overflow-hidden"
                @click.outside="if (activeProofUrl === null) { $wire.set('showPaymentModal', false) }">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <h2 class="text-lg font-bold text-slate-900">
                        {{ $editing_payment_id ? 'Edit Catatan Pembayaran' : 'Catat Penerimaan Pembayaran' }}
                    </h2>
                    <button type="button" wire:click="$set('showPaymentModal', false)"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form wire:submit="recordPayment" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 overflow-y-auto overscroll-contain flex-1 space-y-4 text-sm tabular-nums">
                        <div
                            class="p-3.5 rounded-lg bg-slate-50 border border-slate-200/80 flex justify-between items-center">
                            <span class="text-slate-600 font-medium">Sisa Tagihan Saat Ini</span>
                            <span class="font-bold text-slate-900 text-base">Rp
                                {{ number_format($order->remaining_balance, 0, ',', '.') }}</span>
                        </div>

                        @if ($order->overpaid_amount > 0)
                            <div
                                class="p-3.5 rounded-lg bg-amber-50 border border-amber-200/80 flex justify-between items-center">
                                <span class="text-amber-800 font-semibold">Kembalian</span>
                                <span class="font-bold text-amber-800 text-base">Rp
                                    {{ number_format($order->overpaid_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Nominal Pembayaran Diterima <span
                                    class="text-rose-500">*</span></label>
                            <div x-data="{
                                                    rawAmount: $wire.entangle('payment_amount'),
                                                    displayAmount: '',
                                                    init() {
                                                        this.syncFromWire(this.rawAmount);
                                                        this.$watch('rawAmount', (val) => this.syncFromWire(val));
                                                    },
                                                    syncFromWire(val) {
                                                        const num = Number(val || 0);
                                                        this.displayAmount = num > 0 ? new Intl.NumberFormat('id-ID').format(num) : '';
                                                    },
                                                    updateAmount(e) {
                                                        const digits = (e.target.value || '').replace(/\D/g, '');
                                                        const num = digits ? Number(digits) : 0;
                                                        this.rawAmount = num;
                                                        this.displayAmount = digits ? new Intl.NumberFormat('id-ID').format(num) : '';
                                                    }
                                                }" class="relative">
                                <span
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-sm font-semibold text-slate-400">
                                    Rp
                                </span>
                                <input type="text" inputmode="numeric" :value="displayAmount" @input="updateAmount($event)"
                                    placeholder="0"
                                    class="block w-full rounded-lg border border-slate-200 pl-10 pr-4 py-3 text-sm font-semibold text-slate-900 placeholder:font-normal placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all" />
                            </div>
                            @error('payment_amount') <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                            @enderror
                        </div>

                        <div x-data="{
                                                openPaymentMethod: false,
                                                selectedMethod: $wire.entangle('payment_method'),
                                                methodLabels: @js(collect($paymentMethods)->mapWithKeys(fn($m, $k) => [$k => $m['label']])->all())
                                            }" @click.outside="openPaymentMethod = false" class="relative">
                            <label class="block text-sm font-semibold text-slate-800 mb-2">Metode Pembayaran</label>
                            <button type="button" @click="openPaymentMethod = !openPaymentMethod"
                                class="w-full flex items-center justify-between gap-2 px-4 py-3 rounded-lg border border-slate-200 bg-white hover:border-slate-300 text-sm text-slate-800 transition-all cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden">
                                <span class="truncate"
                                    :class="methodLabels[selectedMethod] ? 'font-medium text-slate-800' : 'text-slate-400'"
                                    x-text="methodLabels[selectedMethod] || 'Pilih metode pembayaran...'">
                                    {{ $paymentMethods[$payment_method]['label'] ?? 'Pilih metode pembayaran...' }}
                                </span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                    :class="{ 'rotate-180': openPaymentMethod }" xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </button>

                            <div x-show="openPaymentMethod" x-cloak x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                                class="absolute left-0 right-0 mt-1.5 bg-white rounded-lg shadow-xl border border-slate-200 py-1.5 z-50 max-h-60 overflow-y-auto divide-y divide-slate-50">
                                @foreach ($paymentMethods as $methodKey => $methodMeta)
                                    <button type="button"
                                        @click="selectedMethod = '{{ $methodKey }}'; openPaymentMethod = false"
                                        class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-sm text-left transition-colors cursor-pointer"
                                        :class="selectedMethod === '{{ $methodKey }}' ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'">
                                        <span class="truncate">{{ $methodMeta['label'] }}</span>
                                        <svg x-show="selectedMethod === '{{ $methodKey }}'" x-cloak
                                            class="w-4 h-4 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg"
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                            stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M20 6 9 17l-5-5" />
                                        </svg>
                                    </button>
                                @endforeach
                            </div>
                            @error('payment_method') <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                            @enderror
                        </div>

                        <div x-data="{ notes: $wire.entangle('payment_notes') }">
                            <div class="flex items-center justify-between mb-2">
                                <label class="block text-sm font-semibold text-slate-800">Keterangan / Catatan
                                    Pembayaran</label>
                                <span class="text-xs text-slate-400">Pilih cepat:</span>
                            </div>

                            <!-- Quick Tags -->
                            <div class="flex flex-wrap gap-1.5 mb-2.5">
                                <button type="button" @click="notes = 'Uang Muka (DP)'"
                                    class="px-2.5 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Uang Muka (DP)
                                </button>
                                <button type="button" @click="notes = 'Pelunasan Servis'"
                                    class="px-2.5 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Pelunasan Servis
                                </button>
                                <button type="button" @click="notes = 'Cicilan / Tambahan Pembayaran'"
                                    class="px-2.5 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Cicilan
                                </button>
                                <button type="button" @click="notes = 'Biaya Sparepart'"
                                    class="px-2.5 py-1 text-xs rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
                                    Biaya Sparepart
                                </button>
                            </div>

                            <textarea x-model="notes" rows="2"
                                placeholder="Misal: Uang Muka (DP) dari pelanggan, atau catatan bukti transfer..."
                                class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"></textarea>
                            @error('payment_notes') <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-2">
                                Bukti Pembayaran
                            </label>

                            @if ($payment_proof)
                                <div
                                    class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/70">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if (method_exists($payment_proof, 'temporaryUrl'))
                                            <img src="{{ $payment_proof->temporaryUrl() }}" alt="Preview Bukti Pembayaran"
                                                class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0 bg-white" />
                                        @else
                                            <div
                                                class="w-12 h-12 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                                <i data-lucide="image" class="w-5 h-5"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-slate-800 truncate">
                                                {{ method_exists($payment_proof, 'getClientOriginalName') ? $payment_proof->getClientOriginalName() : 'Bukti pembayaran dipilih' }}
                                            </p>
                                            <p class="text-xs text-slate-500">Siap disimpan bersama pembayaran</p>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="removePaymentProof"
                                        class="px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer shrink-0">
                                        Hapus
                                    </button>
                                </div>
                            @elseif ($editing_payment_id && $existing_payment_proof_path)
                                <div
                                    class="flex items-center justify-between gap-3 p-3 rounded-lg border border-slate-200 bg-slate-50/70">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="{{ asset('storage/' . $existing_payment_proof_path) }}"
                                            alt="Bukti Pembayaran Tersimpan"
                                            class="w-12 h-12 rounded-lg object-cover border border-slate-200 shrink-0 bg-white" />
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-slate-800 truncate">Bukti pembayaran tersimpan
                                            </p>
                                            <button type="button"
                                                @click="activeProofUrl = '{{ asset('storage/' . $existing_payment_proof_path) }}'"
                                                class="text-xs font-semibold text-primary-600 hover:underline cursor-pointer">
                                                Lihat gambar
                                            </button>
                                        </div>
                                    </div>
                                    <button type="button" wire:click="removePaymentProof"
                                        class="px-3 py-1.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-lg transition-colors cursor-pointer shrink-0">
                                        Hapus
                                    </button>
                                </div>
                            @else
                                <label
                                    class="flex flex-col items-center justify-center gap-1.5 px-4 py-4 rounded-lg border border-dashed border-slate-300 bg-slate-50/60 hover:bg-slate-50 hover:border-primary-400 transition-all cursor-pointer text-center">
                                    <input type="file" wire:model="payment_proof" accept="image/*" class="sr-only" />
                                    <div wire:loading.remove wire:target="payment_proof"
                                        class="flex flex-col items-center gap-1">
                                        <i data-lucide="upload" class="w-5 h-5 text-slate-400"></i>
                                        <span class="text-sm font-medium text-slate-700">Unggah foto struk atau screenshot
                                            transfer</span>
                                        <span class="text-xs text-slate-400">Format JPG, PNG, atau WebP (maks. 5 MB)</span>
                                    </div>
                                    <div wire:loading.flex wire:target="payment_proof"
                                        class="items-center justify-center gap-2 py-2 text-sm font-medium text-primary-600">
                                        <i data-lucide="loader-circle" class="w-4 h-4 animate-spin shrink-0"></i>
                                        <span>Mengunggah bukti...</span>
                                    </div>
                                </label>
                            @endif

                            @error('payment_proof') <span class="text-rose-500 text-xs block mt-1.5">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-slate-100 bg-white flex justify-end gap-2 shrink-0">
                        <button type="button" wire:click="$set('showPaymentModal', false)"
                            class="h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center whitespace-nowrap">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="recordPayment,payment_proof"
                            class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center whitespace-nowrap gap-1.5">
                            <i data-lucide="loader-circle" wire:loading wire:target="recordPayment"
                                class="animate-spin w-4 h-4"></i>
                            <span wire:loading.remove
                                wire:target="recordPayment">{{ $editing_payment_id ? 'Simpan Perubahan' : 'Simpan Pembayaran' }}</span>
                            <span wire:loading wire:target="recordPayment">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Assign Technician -->
    @if ($showAssignTechModal)
        @php
            $selectedTech = $assigned_technician_id
                ? $technicians->firstWhere('user_id', $assigned_technician_id)
                : null;
        @endphp
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
            @keydown.escape.window="$wire.set('showAssignTechModal', false)">
            <div class="bg-white rounded-lg shadow-xl max-w-lg w-full p-6 space-y-5 border border-slate-200"
                @click.outside="$wire.set('showAssignTechModal', false)">
                <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-slate-100">
                    <h2 class="text-lg font-bold text-slate-900">Tugaskan Teknisi</h2>
                    <button type="button" wire:click="$set('showAssignTechModal', false)"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <form wire:submit="assignTechnician" class="space-y-5">
                    <div x-data="{
                                                openTech: false,
                                                selectedTechId: $wire.entangle('assigned_technician_id'),
                                                techLabels: @js($technicians->mapWithKeys(fn($t) => [$t->user_id => ($t->user?->name ?? '-') . ' (' . ucfirst($t->specialization) . ')'])->all())
                                            }" @click.outside="openTech = false" class="relative text-sm">
                        <label class="block text-sm font-semibold text-slate-800 mb-2">Pilih Teknisi Penanggung
                            Jawab</label>
                        <button type="button" @click="openTech = !openTech"
                            class="w-full flex items-center justify-between gap-2 px-4 py-3 rounded-lg border text-sm transition-all cursor-pointer focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden"
                            :class="selectedTechId ? 'border-primary-500 bg-primary-50/40 text-primary-900 font-semibold' : 'border-slate-200 bg-white text-slate-800 hover:border-slate-300'">
                            <span class="truncate"
                                x-text="selectedTechId && techLabels[selectedTechId] ? techLabels[selectedTechId] : 'Antrean Terbuka (Belum Ada Teknisi)'">
                                @if ($selectedTech)
                                    {{ $selectedTech->user?->name }} ({{ ucfirst($selectedTech->specialization) }})
                                @else
                                    Antrean Terbuka (Belum Ada Teknisi)
                                @endif
                            </span>
                            <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200"
                                :class="{ 'rotate-180': openTech }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div x-show="openTech" x-cloak x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                            class="absolute left-0 right-0 mt-1.5 bg-white rounded-lg shadow-xl border border-slate-200 py-1.5 z-50 max-h-60 overflow-y-auto divide-y divide-slate-50">
                            <button type="button" @click="selectedTechId = ''; openTech = false"
                                class="w-full flex items-center justify-between px-4 py-2.5 text-sm text-left transition-colors cursor-pointer"
                                :class="!selectedTechId ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-600 hover:bg-slate-50'">
                                <span>Antrean Terbuka (Belum Ada Teknisi)</span>
                                <svg x-show="!selectedTechId" x-cloak class="w-4 h-4 text-primary-600 shrink-0"
                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 6 9 17l-5-5" />
                                </svg>
                            </button>

                            @foreach ($technicians as $tech)
                                <button type="button" @click="selectedTechId = '{{ $tech->user_id }}'; openTech = false"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-2.5 text-sm text-left transition-colors cursor-pointer"
                                    :class="selectedTechId === '{{ $tech->user_id }}' ? 'bg-primary-50 text-primary-700 font-semibold' : 'text-slate-700 hover:bg-slate-50'">
                                    <div class="min-w-0">
                                        <span class="block truncate">{{ $tech->user?->name }}</span>
                                        <span class="block text-xs font-normal truncate"
                                            :class="selectedTechId === '{{ $tech->user_id }}' ? 'text-primary-600/80' : 'text-slate-400'">
                                            Spesialisasi: {{ ucfirst($tech->specialization) }}
                                        </span>
                                    </div>
                                    <svg x-show="selectedTechId === '{{ $tech->user_id }}'" x-cloak
                                        class="w-4 h-4 text-primary-600 shrink-0" xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                                        stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 6 9 17l-5-5" />
                                    </svg>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="$set('showAssignTechModal', false)"
                            class="h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center whitespace-nowrap">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="assignTechnician"
                            class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                            <i data-lucide="loader-circle" class="w-4 h-4 animate-spin" wire:loading
                                wire:target="assignTechnician"></i>
                            <span>Simpan Penugasan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal: Perbarui Status -->
    @if ($showUpdateStatusModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4"
            @keydown.escape.window="$wire.set('showUpdateStatusModal', false)">
            <div x-data="{
                                        selectedStatus: $wire.entangle('new_status'),
                                        currentStatus: @js($order->status),
                                        activeStatuses: @js($activeStatusKeys),
                                        terminalStatuses: @js($terminalStatusKeys),
                                        get isCurrentTerminal() {
                                            return this.terminalStatuses.includes(this.currentStatus);
                                        },
                                        get isBackwardOrReopen() {
                                            if (!this.selectedStatus || this.selectedStatus === this.currentStatus) return false;
                                            if (this.isCurrentTerminal) return true;
                                            const fromIdx = this.activeStatuses.indexOf(this.currentStatus);
                                            const toIdx = this.activeStatuses.indexOf(this.selectedStatus);
                                            return fromIdx !== -1 && toIdx !== -1 && toIdx < fromIdx;
                                        }
                                    }"
                class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] flex flex-col border border-slate-200 overflow-hidden"
                @click.outside="$wire.set('showUpdateStatusModal', false)">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 shrink-0">
                    <h2 class="text-lg font-bold text-slate-900">Perbarui Status</h2>
                    <button type="button" wire:click="$set('showUpdateStatusModal', false)"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                @php
                    $statusDotColors = [
                        'received' => 'bg-blue-600',
                        'diagnosing' => 'bg-purple-600',
                        'waiting_approval' => 'bg-amber-500',
                        'in_progress' => 'bg-indigo-600',
                        'waiting_parts' => 'bg-orange-500',
                        'testing' => 'bg-violet-600',
                        'ready_for_pickup' => 'bg-sky-500',
                        'completed' => 'bg-emerald-500',
                        'unrepairable' => 'bg-rose-600',
                        'cancelled' => 'bg-rose-500',
                    ];
                @endphp

                <form wire:submit="updateStatusWithNotes" class="flex flex-col flex-1 min-h-0">
                    <div class="p-6 overflow-y-auto flex-1 space-y-5">
                        <div class="space-y-4">
                            <!-- Group 1: Proses Pengerjaan -->
                            <div>
                                <label class="block font-semibold text-slate-800 text-xs uppercase tracking-wider mb-2">
                                    Proses Pengerjaan <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach ($activeStatusKeys as $key)
                                        @php
                                            $meta = $statusOptions[$key];
                                            $isCurrent = $order->status === $key;
                                            $dotClass = $statusDotColors[$key] ?? 'bg-slate-400';
                                        @endphp
                                        <label
                                            class="group relative flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg border cursor-pointer transition-all"
                                            :class="selectedStatus === '{{ $key }}' ? 'bg-primary-50/70 border-primary-500 ring-2 ring-primary-500/15' : 'bg-white border-slate-200 hover:border-slate-300 hover:bg-slate-50/70'">
                                            <input type="radio" name="new_status" x-model="selectedStatus" value="{{ $key }}"
                                                class="sr-only">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                                <span class="text-sm leading-snug"
                                                    :class="selectedStatus === '{{ $key }}' ? 'font-semibold text-primary-900' : 'font-medium text-slate-700 group-hover:text-slate-900'">
                                                    {{ $meta['badge'] ?? $meta['label'] }}
                                                </span>
                                                @if ($isCurrent)
                                                    <span
                                                        class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 shrink-0 whitespace-nowrap">Saat
                                                        ini</span>
                                                @endif
                                            </div>
                                            <span
                                                class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                                :class="selectedStatus === '{{ $key }}' ? 'bg-primary-600 border border-primary-600 text-white' : 'border border-slate-300 bg-white group-hover:border-slate-400'">
                                                <svg x-show="selectedStatus === '{{ $key }}'" x-cloak class="w-2.5 h-2.5"
                                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="3.5" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M20 6 9 17l-5-5" />
                                                </svg>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Group 2: Status Akhir -->
                            <div class="pt-3 border-t border-slate-100">
                                <label class="block font-semibold text-slate-500 text-xs uppercase tracking-wider mb-2">
                                    Status Akhir
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    @foreach ($terminalStatusKeys as $key)
                                        @php
                                            $meta = $statusOptions[$key];
                                            $isCurrent = $order->status === $key;
                                            $dotClass = $statusDotColors[$key] ?? 'bg-slate-400';
                                        @endphp
                                        <label
                                            class="group relative flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg border cursor-pointer transition-all"
                                            :class="selectedStatus === '{{ $key }}' ? 'bg-primary-50/70 border-primary-500 ring-2 ring-primary-500/15' : 'bg-white border-slate-200 hover:border-slate-300 hover:bg-slate-50/70'">
                                            <input type="radio" name="new_status" x-model="selectedStatus" value="{{ $key }}"
                                                class="sr-only">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                                <span class="text-sm leading-snug"
                                                    :class="selectedStatus === '{{ $key }}' ? 'font-semibold text-primary-900' : 'font-medium text-slate-700 group-hover:text-slate-900'">
                                                    {{ $meta['badge'] ?? $meta['label'] }}
                                                </span>
                                                @if ($isCurrent)
                                                    <span
                                                        class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 shrink-0 whitespace-nowrap">Saat
                                                        ini</span>
                                                @endif
                                            </div>
                                            <span
                                                class="w-4 h-4 rounded-full flex items-center justify-center shrink-0 transition-colors"
                                                :class="selectedStatus === '{{ $key }}' ? 'bg-primary-600 border border-primary-600 text-white' : 'border border-slate-300 bg-white group-hover:border-slate-400'">
                                                <svg x-show="selectedStatus === '{{ $key }}'" x-cloak class="w-2.5 h-2.5"
                                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="3.5" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M20 6 9 17l-5-5" />
                                                </svg>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            @error('new_status')
                                <span class="text-rose-500 text-xs mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div x-show="isBackwardOrReopen" x-cloak
                            class="flex items-start gap-2.5 p-3.5 rounded-lg bg-amber-50 border border-amber-200/90 text-xs text-amber-900 leading-relaxed">
                            <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600 shrink-0 mt-0.5"></i>
                            <div>
                                <template x-if="isCurrentTerminal">
                                    <span><strong>Membuka kembali status akhir:</strong> Perubahan ini dapat memengaruhi
                                        perhitungan garansi, komisi, dan laporan. Wajib isi alasan di kolom
                                        keterangan.</span>
                                </template>
                                <template x-if="!isCurrentTerminal">
                                    <span><strong>Mengembalikan ke tahap sebelumnya:</strong> Wajib cantumkan alasan singkat
                                        agar tercatat jelas di riwayat aktivitas.</span>
                                </template>
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-800 text-sm mb-2">
                                Keterangan
                                <span x-show="isBackwardOrReopen" x-cloak class="text-rose-500">*</span>
                            </label>
                            <textarea wire:model="status_notes" rows="3"
                                :placeholder="isBackwardOrReopen ? 'Wajib diisi. Contoh: Gagal QC layar masih berkedip / Salah klik status sebelumnya...' : 'Contoh: IC CPU short, unit tidak bisa diperbaiki / Menunggu sparepart LCD tiba dari suplier / Selesai QC siap diserahkan...'"
                                class="block w-full rounded-lg border border-slate-200 p-4 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"></textarea>
                            @error('status_notes')
                                <span class="text-rose-500 text-xs mt-1.5 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="px-6 py-4 border-t border-slate-100 bg-white flex justify-end gap-2 shrink-0">
                        <button type="button" wire:click="$set('showUpdateStatusModal', false)"
                            class="h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center whitespace-nowrap">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="updateStatusWithNotes"
                            class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 disabled:opacity-50 rounded-lg transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer shadow-xs whitespace-nowrap">
                            <i data-lucide="loader-circle" class="w-4 h-4 animate-spin" wire:loading
                                wire:target="updateStatusWithNotes"></i>
                            <span>Simpan Status</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Dialog: Peringatan Rincian Servis Kosong Sebelum Cetak Nota -->
    <div x-show="showPrintBlockedModal" x-cloak @keydown.escape.window="showPrintBlockedModal = false"
        class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div x-show="showPrintBlockedModal" x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 transition-opacity"
            @click="showPrintBlockedModal = false"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
            <div x-show="showPrintBlockedModal" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all w-full sm:my-8 sm:max-w-xl p-4 sm:p-6 border border-slate-200 space-y-3.5 sm:space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3 min-w-0">
                        <div
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <i data-lucide="file-warning" class="w-5 h-5"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug">Rincian Jasa & Sparepart Masih Kosong</h3>
                        </div>
                    </div>
                    <button type="button" @click="showPrintBlockedModal = false"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <div
                    class="bg-amber-50/70 border border-amber-200/80 rounded-lg p-3.5 sm:p-4 text-xs sm:text-sm text-amber-950 leading-relaxed">
                    Nota servis membutuhkan minimal <strong>satu item jasa atau sparepart</strong> pada bagian
                    <strong>Rincian Biaya</strong> agar total biaya dan garansi tercatat jelas bagi pelanggan.
                </div>

                <div
                    class="bg-slate-50 border border-slate-200/80 rounded-lg p-3.5 sm:p-4 text-xs sm:text-sm text-slate-700 leading-relaxed flex items-start gap-2.5">
                    <i data-lucide="info" class="w-4 h-4 text-primary-600 shrink-0 mt-0.5"></i>
                    <div>
                        <span class="font-semibold text-slate-900">Ingin mencetak bukti serah terima unit?</span>
                        <p class="text-slate-600 mt-0.5">
                            Gunakan tombol <strong>Tanda Terima</strong> di bagian atas halaman tanpa harus mengisi
                            rincian biaya terlebih dahulu.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-100">
                    <button type="button" @click="showPrintBlockedModal = false"
                        class="w-full sm:w-auto h-10 px-5 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center text-center">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if (!$isTechnician)
        {{-- Modal Dialog: Peringatan Dampak Perubahan Edit Order --}}
        <div x-show="showEditWarningModal" x-cloak @keydown.escape.window="showEditWarningModal = false"
            class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <!-- Backdrop -->
            <div x-show="showEditWarningModal" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 transition-opacity"
                @click="showEditWarningModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div x-show="showEditWarningModal" x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all w-full sm:my-8 sm:max-w-xl p-4 sm:p-6 border border-slate-200 space-y-3.5 sm:space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div
                                class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug">Perhatian: Edit Data Order</h3>
                                <p class="mt-0.5 text-xs text-slate-500 truncate">Order {{ $order->order_number }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showEditWarningModal = false"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                            aria-label="Tutup">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <div
                        class="bg-amber-50/70 border border-amber-200/80 rounded-lg p-3.5 sm:p-4 text-xs sm:text-sm text-amber-950 leading-relaxed space-y-2">
                        <p class="font-semibold">
                            Perubahan pada order ini akan memperbarui data terkait secara langsung:
                        </p>
                        <ul class="space-y-1.5 list-disc list-outside pl-4 text-amber-900">
                            <li><strong>Data Pelanggan & Perangkat:</strong> Nama, kontak, dan spesifikasi unit akan ikut
                                diperbarui.</li>
                            <li><strong>Dokumen Cetak:</strong> Nota servis, tanda terima, dan garansi otomatis menggunakan
                                data terbaru.</li>
                            <li><strong>Tracking Pelanggan:</strong> Informasi yang tampil di halaman tracking publik akan
                                ikut menyesuaikan.</li>
                        </ul>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Pastikan perubahan sudah sesuai dengan kondisi fisik unit atau konfirmasi pelanggan.
                    </p>

                    <div
                        class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showEditWarningModal = false"
                            class="w-full sm:w-auto h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center">
                            Batal
                        </button>
                        <a href="{{ route('orders.edit', $order->id) }}" wire:navigate
                            class="w-full sm:w-auto h-10 px-5 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="edit-3" class="w-4 h-4"></i>
                            <span>Lanjutkan Edit Order</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Modal Dialog: Konfirmasi Hapus Order Secara Permanen --}}
        <div x-show="showDeleteOrderModal" x-cloak @keydown.escape.window="showDeleteOrderModal = false"
            class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <!-- Backdrop -->
            <div x-show="showDeleteOrderModal" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-900/60 transition-opacity"
                @click="showDeleteOrderModal = false"></div>

            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div x-show="showDeleteOrderModal" x-transition:enter="ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all w-full sm:my-8 sm:max-w-xl p-4 sm:p-6 border border-slate-200 space-y-3.5 sm:space-y-4"
                    @click.away="showDeleteOrderModal = false">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3 min-w-0">
                            <div
                                class="w-9 h-9 sm:w-10 sm:h-10 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                                <i data-lucide="alert-octagon" class="w-5 h-5 text-rose-600"></i>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug">Konfirmasi Penghapusan Order</h3>
                                <p class="mt-0.5 text-xs text-slate-500 truncate">Order {{ $order->order_number }}</p>
                            </div>
                        </div>
                        <button type="button" @click="showDeleteOrderModal = false"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer shrink-0"
                            aria-label="Tutup">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>

                    <div
                        class="bg-rose-50/70 border border-rose-200/80 rounded-lg p-3.5 sm:p-4 text-xs sm:text-sm text-rose-950 leading-relaxed space-y-2">
                        <p class="font-semibold">
                            Peringatan: Tindakan ini bersifat permanen dan tidak dapat dibatalkan.
                        </p>
                        <ul class="space-y-1.5 list-disc list-outside pl-4 text-rose-900">
                            <li><strong>Pencatatan Transaksi:</strong> Order ini akan dihapus dari daftar servis, laporan
                                keuangan, dan mutasi kas toko.</li>
                            <li><strong>Riwayat & Dokumentasi:</strong> Seluruh log aktivitas, checklist kondisi fisik, dan
                                foto unit akan ikut terhapus.</li>
                            <li><strong>Nota & Tracking Publik:</strong> Tautan tracking online pelanggan akan dinonaktifkan
                                secara permanen.</li>
                        </ul>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Apakah Anda yakin ingin menghapus order servis ini secara permanen?
                    </p>

                    <div
                        class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="showDeleteOrderModal = false"
                            class="w-full sm:w-auto h-10 px-4 text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer inline-flex items-center justify-center">
                            Batal
                        </button>
                        <button type="button" wire:click="deleteOrder"
                            class="w-full sm:w-auto h-10 px-5 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg transition-colors shadow-2xs inline-flex items-center justify-center gap-2 cursor-pointer">
                            <i data-lucide="loader-circle" wire:loading wire:target="deleteOrder"
                                class="animate-spin w-4 h-4"></i>
                            <i data-lucide="trash-2" wire:loading.remove wire:target="deleteOrder" class="w-4 h-4"></i>
                            <span wire:loading.remove wire:target="deleteOrder">Ya, Hapus Permanen</span>
                            <span wire:loading wire:target="deleteOrder">Menghapus...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Preview Bukti Pembayaran --}}
    <div x-show="activeProofUrl !== null" x-cloak class="fixed inset-0 z-60 overflow-y-auto" role="dialog"
        aria-modal="true">
        <div x-show="activeProofUrl !== null" x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" class="fixed inset-0 bg-slate-950/80 transition-opacity"
            @click="activeProofUrl = null"></div>

        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
            <div x-show="activeProofUrl !== null" x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all max-w-2xl w-full border border-slate-800/20"
                @click.away="activeProofUrl = null">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-white">
                    <div class="flex items-center gap-2">
                        <i data-lucide="image" class="w-4 h-4 text-slate-500"></i>
                        <h3 class="text-base font-semibold text-slate-900">Bukti Pembayaran</h3>
                    </div>
                    <button type="button" @click="activeProofUrl = null"
                        class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>
                <div
                    class="p-3 sm:p-4 bg-slate-900 flex items-center justify-center min-h-[260px] max-h-[70vh] overflow-hidden">
                    <img :src="activeProofUrl" alt="Bukti Pembayaran"
                        class="max-w-full max-h-[65vh] object-contain rounded-lg shadow-md" />
                </div>
                <div class="flex items-center justify-end gap-2 px-5 py-3.5 border-t border-slate-100 bg-white">
                    <a :href="activeProofUrl" target="_blank"
                        class="h-10 px-4 inline-flex items-center justify-center gap-1.5 text-sm font-semibold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-lg transition-colors">
                        <i data-lucide="external-link" class="w-4 h-4 text-slate-400"></i>
                        <span>Buka Asli</span>
                    </a>
                    <button type="button" @click="activeProofUrl = null"
                        class="h-10 px-4 inline-flex items-center justify-center text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>