<div class="flex flex-col gap-6"
    x-data="{ showPaymentHistoryModal: false, activeProofUrl: null }"
    @keydown.escape.window="if (activeProofUrl !== null) { activeProofUrl = null } else { showPaymentHistoryModal = false }">
    @if ($isInvalid)
        <!-- Invalid / Expired Token State -->
        <div class="bg-white rounded-lg p-8 text-center border border-slate-200/80 shadow-2xs space-y-4 max-w-lg mx-auto my-8">
            <div class="w-16 h-16 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
                <i data-lucide="shield-alert" class="w-8 h-8"></i>
            </div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Tautan Pelacakan Tidak Valid</h1>
                <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                    {{ $errorMessage }}
                    Pastikan Anda membuka tautan yang dikirimkan oleh pihak toko kami atau hubungi nomor WhatsApp toko untuk konfirmasi status unit Anda.
                </p>
            </div>
        </div>
    @elseif (! $isVerified)
        <!-- Phone Verification Gate -->
        <div class="bg-white rounded-lg p-6 sm:p-8 border border-slate-200/80 shadow-2xs space-y-5 max-w-md w-full mx-auto my-8">
            <div class="text-center space-y-2">
                <div class="w-12 h-12 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center mx-auto">
                    <i data-lucide="lock" class="w-6 h-6"></i>
                </div>
                <h1 class="text-lg font-bold text-slate-900">Verifikasi Akses Pelacakan</h1>
                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
                    Untuk menjaga privasi data order <span class="font-semibold text-slate-800">{{ $order->order_number }}</span>, masukkan <strong>4 digit terakhir</strong> atau nomor HP yang terdaftar saat servis.
                </p>
            </div>

            <form wire:submit="verifyPhone" class="space-y-4">
                <div>
                    <label for="phone_verification" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        4 Digit Terakhir / No. WhatsApp Anda
                    </label>
                    <input
                        wire:model="phoneVerification"
                        type="tel"
                        inputmode="numeric"
                        id="phone_verification"
                        autocomplete="tel"
                        autofocus
                        required
                        placeholder="Contoh: 3210 atau 0812xxxx3210"
                        class="block w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden tabular-nums"
                    >
                    @if ($verificationError)
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $verificationError }}</p>
                    @endif
                </div>

                <x-button
                    type="submit"
                    variant="primary"
                    class="w-full"
                    loading="verifyPhone"
                    icon="unlock"
                >
                    Buka Status Servis
                </x-button>
            </form>
        </div>
    @else
        @php
            $statusLabels = [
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

            $paymentMethodLabels = [
                'cash' => 'Tunai',
                'qris' => 'QRIS',
                'transfer' => 'Transfer',
                'debit' => 'Debit',
                'credit' => 'Kredit',
                'va' => 'VA',
                'gopay' => 'GoPay',
                'ovo' => 'OVO',
                'dana' => 'DANA',
                'shopeepay' => 'ShopeePay',
                'linkaja' => 'LinkAja',
                'other' => 'Lainnya',
            ];

            $statusLabel = $statusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status));
            $currentDotClass = $currentStatusDotColors[$order->status] ?? 'bg-slate-400';
        @endphp

        <!-- Top Bar / Header -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white p-4 sm:p-5 rounded-lg border border-slate-200/80 shadow-2xs">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 min-w-0">
                <div class="flex items-center gap-2 min-w-0">
                    <div
                        x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ $order->order_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="group inline-flex items-center gap-2 cursor-pointer select-all min-w-0"
                        title="Klik untuk menyalin nomor order"
                    >
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 tracking-tight leading-none group-hover:text-primary-600 transition-colors truncate">
                            Order {{ $order->order_number }}
                        </h1>
                        <span class="inline-flex items-center justify-center p-1.5 rounded-lg text-slate-400 group-hover:text-primary-600 group-hover:bg-primary-50 transition-all shrink-0">
                            <i x-show="!copied" data-lucide="copy" class="w-4 h-4"></i>
                            <i x-show="copied" x-cloak data-lucide="check" class="w-4 h-4 text-emerald-600"></i>
                        </span>
                        <span
                            x-show="copied"
                            x-cloak
                            x-transition
                            class="text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-md shrink-0"
                        >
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

            @if ($store?->phone)
                <div class="pt-3.5 border-t border-slate-100 sm:pt-0 sm:border-t-0 w-full sm:w-auto">
                    <x-button
                        href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $store->phone) }}?text={{ rawurlencode('Halo ' . ($store->name ?? '') . ', saya ingin bertanya mengenai servis ' . $order->order_number) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        variant="success"
                        icon="whatsapp"
                        class="w-full sm:w-auto"
                    >
                        Hubungi Admin
                    </x-button>
                </div>
            @endif
        </div>

        <!-- Status Pengerjaan Saat Ini (Read-Only) -->
        <div class="bg-white border border-slate-200/80 p-4 sm:p-5 rounded-lg shadow-2xs space-y-4">
            <div class="flex items-center gap-3.5">
                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                    <i data-lucide="activity" class="w-5 h-5"></i>
                </div>
                <div class="flex flex-col justify-center gap-1">
                    <span class="text-xs font-normal text-slate-500 leading-tight">Status Pengerjaan Saat Ini</span>
                    <div class="inline-flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $currentDotClass }}"></span>
                        <span class="text-sm sm:text-base font-semibold text-slate-900 leading-tight">{{ $statusLabel }}</span>
                    </div>
                </div>
            </div>

            <!-- Customer Info Notice (Waiting Approval - Read-Only) -->
            @if ($order->status === 'waiting_approval')
                @php
                    $latestNote = $order->histories->whereNotNull('notes')->sortByDesc('created_at')->first()?->notes;
                @endphp
                <div class="p-4 sm:p-5 rounded-lg bg-amber-50/80 border border-amber-200 space-y-2.5">
                    <div class="flex items-start gap-3">
                        <i data-lucide="info" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
                        <div class="space-y-1">
                            <h2 class="text-sm font-semibold text-amber-900">Menunggu Konfirmasi Persetujuan Biaya</h2>
                            <p class="text-xs sm:text-sm text-amber-800 leading-relaxed">
                                Teknisi kami telah selesai memeriksa unit Anda. Rincian perbaikan dan estimasi biaya dapat dilihat pada bagian <strong>Rincian Biaya</strong> di bawah. Silakan hubungi admin toko melalui WhatsApp untuk konfirmasi persetujuan agar perbaikan dapat segera kami lanjutkan.
                            </p>
                        </div>
                    </div>
                    @if ($latestNote)
                        <div class="text-sm text-amber-900 bg-white/80 p-3 rounded-lg border border-amber-100">
                            <span class="font-semibold block text-xs text-amber-600 mb-0.5">Catatan Teknisi:</span>
                            {{ $latestNote }}
                        </div>
                    @endif
                </div>
            @elseif ($order->status === 'unrepairable')
                @php
                    $latestNote = $order->histories->whereNotNull('notes')->sortByDesc('created_at')->first()?->notes;
                @endphp
                <div class="p-4 rounded-lg bg-rose-50 border border-rose-200 space-y-2">
                    <div class="flex items-center gap-2.5 text-rose-800">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-rose-600 shrink-0"></i>
                        <h2 class="text-sm font-semibold">Perangkat Tidak Dapat Diperbaiki</h2>
                    </div>
                    @if ($latestNote)
                        <div class="text-sm text-rose-900 bg-white/80 p-3 rounded-lg border border-rose-100">
                            <span class="font-semibold block text-xs text-rose-600 mb-0.5">Catatan Teknisi:</span>
                            {{ $latestNote }}
                        </div>
                    @endif
                    <p class="text-xs sm:text-sm text-rose-700 leading-relaxed">
                        Unit telah dirakit kembali seperti semula. Silakan kunjungi toko kami untuk mengambil perangkat Anda.
                    </p>
                </div>
            @elseif ($order->status === 'cancelled')
                @php
                    $latestNote = $order->histories->whereNotNull('notes')->sortByDesc('created_at')->first()?->notes;
                @endphp
                <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex items-center gap-2.5 text-slate-800">
                        <i data-lucide="x-circle" class="w-5 h-5 text-slate-500 shrink-0"></i>
                        <h2 class="text-sm font-semibold">Perbaikan Servis Dibatalkan</h2>
                    </div>
                    @if ($latestNote)
                        <div class="text-sm text-slate-800 bg-white p-3 rounded-lg border border-slate-200">
                            <span class="font-semibold block text-xs text-slate-500 mb-0.5">Keterangan:</span>
                            {{ $latestNote }}
                        </div>
                    @endif
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Perangkat dapat diambil kembali di toko kami pada jam operasional.
                    </p>
                </div>
            @elseif ($order->status === 'waiting_parts')
                @php
                    $latestNote = $order->histories->whereNotNull('notes')->sortByDesc('created_at')->first()?->notes;
                @endphp
                <div class="p-4 rounded-lg bg-amber-50 border border-amber-200 space-y-2">
                    <div class="flex items-center gap-2.5 text-amber-800">
                        <i data-lucide="package" class="w-5 h-5 text-amber-600 shrink-0"></i>
                        <h2 class="text-sm font-semibold">Sedang Menunggu Suku Cadang (Sparepart)</h2>
                    </div>
                    @if ($latestNote)
                        <div class="text-sm text-amber-900 bg-white/80 p-3 rounded-lg border border-amber-100">
                            <span class="font-semibold block text-xs text-amber-600 mb-0.5">Catatan Teknisi:</span>
                            {{ $latestNote }}
                        </div>
                    @endif
                    <p class="text-xs sm:text-sm text-amber-700 leading-relaxed">
                        Pengerjaan akan segera dilanjutkan begitu suku cadang tiba di bengkel kami.
                    </p>
                </div>
            @endif
        </div>

        <!-- Main Content Grid (Identik dengan Order Detail tanpa aksi CRUD) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left 1 Col: Customer & Device Overview -->
            <div class="flex flex-col gap-6"
    x-data="{ showPaymentHistoryModal: false, activeProofUrl: null }"
    @keydown.escape.window="if (activeProofUrl !== null) { activeProofUrl = null } else { showPaymentHistoryModal = false }">
                <!-- Customer Card (Verified Owner) -->
                <div class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-4">
                    <div class="pb-3 border-b border-slate-100">
                        <h3 class="text-base font-semibold text-slate-900">Data Pelanggan</h3>
                    </div>

                    @if ($order->customer)
                        <dl class="space-y-3.5">
                            <div>
                                <dt class="text-xs font-normal text-slate-500">Nama Pelanggan</dt>
                                <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                    {{ $order->customer->name }}
                                </dd>
                            </div>
                            @if ($order->customer->phone)
                                <div>
                                    <dt class="text-xs font-normal text-slate-500">No. WhatsApp / HP</dt>
                                    <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words inline-flex items-center gap-1.5 tabular-nums">
                                        <x-whatsapp-icon class="w-4 h-4 text-emerald-600 shrink-0" />
                                        <span>{{ $order->customer->phone }}</span>
                                    </dd>
                                </div>
                            @endif
                            @if ($order->customer->address)
                                <div>
                                    <dt class="text-xs font-normal text-slate-500">Alamat Pelanggan</dt>
                                    <dd class="mt-0.5 text-sm font-medium text-slate-900 break-words leading-relaxed">
                                        {{ $order->customer->address }}
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-slate-500">Pelanggan Umum</p>
                    @endif
                </div>

                <!-- Customer Complaint Card -->
                <div x-data="{ open: true }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                        :class="{ 'pb-3 border-b border-slate-100': open }"
                    >
                        <h3 class="text-base font-semibold text-slate-900">Keluhan Pelanggan</h3>
                        <span class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </span>
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="pt-4"
                    >
                        <p class="text-sm font-normal text-slate-700 leading-relaxed break-words">
                            {{ $order->complaints ?: ($order->complaint ?: 'Tidak ada catatan keluhan khusus.') }}
                        </p>
                    </div>
                </div>

                <!-- Device Details Card (Tanpa PIN/Passcode) -->
                <div x-data="{ open: true }" class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs">
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                        :class="{ 'pb-3 border-b border-slate-100': open }"
                    >
                        <h3 class="text-base font-semibold text-slate-900">Data Perangkat</h3>
                        <span class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                            <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                        </span>
                    </button>

                    @php
                        $deviceImei = $order->device?->imei ?: ($order->device?->serial_number ?: $order->device?->imei_or_serial);
                        $maskedImei = $deviceImei && strlen($deviceImei) > 8
                            ? substr($deviceImei, 0, 4) . '••••' . substr($deviceImei, -4)
                            : $deviceImei;
                    @endphp

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-150"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="pt-4"
                    >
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
                            @if ($maskedImei)
                                <div>
                                    <dt class="text-xs font-normal text-slate-500">Nomor IMEI / SN</dt>
                                    <dd class="mt-0.5 text-sm font-medium text-slate-900 break-all">
                                        {{ $maskedImei }}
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
                        <button
                            type="button"
                            @click="open = !open"
                            :aria-expanded="open"
                            class="w-full flex items-center justify-between gap-3 text-left cursor-pointer group"
                            :class="{ 'pb-3 border-b border-slate-100': open }"
                        >
                            <h3 class="text-base font-semibold text-slate-900">Kondisi Fisik Awal</h3>
                            <span class="w-8 h-8 rounded-lg bg-slate-50 group-hover:bg-slate-100 border border-slate-200/80 flex items-center justify-center text-slate-500 group-hover:text-slate-700 transition-colors shrink-0">
                                <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180': open }" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            class="pt-4"
                        >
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
                @endif

                <!-- Foto Kondisi Fisik Unit Card -->
                @if (is_array($order->photos) && count($order->photos) > 0)
                    <div
                        x-data="{ activePhotoUrl: null }"
                        @keydown.escape.window="activePhotoUrl = null"
                        class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-3"
                    >
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <h3 class="text-base font-semibold text-slate-900">Foto Kondisi Fisik Unit</h3>
                            <span class="text-xs font-medium px-2 py-0.5 rounded-md bg-slate-100 text-slate-600">
                                {{ count($order->photos) }} Foto
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-2.5">
                            @foreach ($order->photos as $photo)
                                @php
                                    $photoUrl = asset('storage/'.$photo);
                                @endphp
                                <button
                                    type="button"
                                    @click="activePhotoUrl = '{{ $photoUrl }}'"
                                    class="block rounded-lg overflow-hidden border border-slate-200 aspect-square group bg-slate-50 relative hover:border-primary-400 hover:shadow-xs transition-all cursor-pointer text-left focus:outline-none focus:ring-2 focus:ring-primary-500"
                                >
                                    <img
                                        src="{{ $photoUrl }}"
                                        alt="Foto Fisik Unit"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200"
                                    />
                                </button>
                            @endforeach
                        </div>

                        <!-- Modal Preview Foto -->
                        <div
                            x-show="activePhotoUrl !== null"
                            x-cloak
                            class="fixed inset-0 z-50 overflow-y-auto"
                            role="dialog"
                            aria-modal="true"
                        >
                            <div
                                x-show="activePhotoUrl !== null"
                                class="fixed inset-0 bg-slate-950/80 backdrop-blur-xs transition-opacity"
                                @click="activePhotoUrl = null"
                            ></div>

                            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                                <div
                                    x-show="activePhotoUrl !== null"
                                    class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all max-w-3xl w-full border border-slate-800/20"
                                    @click.away="activePhotoUrl = null"
                                >
                                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-white">
                                        <div class="flex items-center gap-2">
                                            <i data-lucide="image" class="w-4 h-4 text-slate-500"></i>
                                            <h3 class="text-base font-semibold text-slate-900">Foto Kondisi Fisik Unit</h3>
                                        </div>
                                        <button
                                            type="button"
                                            @click="activePhotoUrl = null"
                                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                                            aria-label="Tutup"
                                        >
                                            <i data-lucide="x" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <div class="p-3 sm:p-4 bg-slate-900 flex items-center justify-center min-h-[260px] max-h-[70vh] overflow-hidden">
                                        <img
                                            :src="activePhotoUrl"
                                            alt="Foto Fisik Unit"
                                            class="max-w-full max-h-[65vh] object-contain rounded-lg shadow-md"
                                        />
                                    </div>
                                    <div class="flex items-center justify-end gap-2 px-5 py-3.5 border-t border-slate-100 bg-white">
                                        <button
                                            type="button"
                                            @click="activePhotoUrl = null"
                                            class="h-10 px-4 inline-flex items-center justify-center text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 rounded-lg transition-colors cursor-pointer"
                                        >
                                            Tutup
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Technician Card (Read-Only) -->
                @if ($order->technician)
                    <div class="bg-white p-5 rounded-lg border border-slate-200/80 shadow-2xs space-y-3">
                        <div class="pb-3 border-b border-slate-100">
                            <h3 class="text-base font-semibold text-slate-900">Teknisi Bertugas</h3>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-semibold text-sm shrink-0">
                                {{ strtoupper(substr($order->technician->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900 truncate">{{ $order->technician->name }}</p>
                                <p class="text-xs text-slate-500">Teknisi Penanggung Jawab</p>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right 2 Cols: Billing & Timeline -->
            <div class="lg:col-span-2 flex flex-col gap-6">
                <!-- Billing & Items Card (Read-Only, matching Order Detail) -->
                <div class="bg-white p-4 sm:p-6 rounded-lg border border-slate-200/80 shadow-2xs space-y-4 sm:space-y-6">
                    @php
                        $serviceItems = $order->items->whereNull('service_order_part_id');
                        $sparepartItems = $order->items->whereNotNull('service_order_part_id');
                        $hasItems = $order->items->isNotEmpty();
                        $successfulPayments = $order->payments->where('status', 'success');
                        $itemGroups = collect([
                            [
                                'title' => 'Layanan',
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
                        ])->filter(fn ($group) => $group['items']->isNotEmpty());
                    @endphp

                    <div class="flex items-center gap-2 flex-wrap pb-3.5 sm:pb-4 border-b border-slate-100">
                        <h2 class="text-sm sm:text-base font-semibold text-slate-900">Rincian Biaya</h2>
                        @if ($hasItems && $order->payment_status)
                            <x-badge :status="$order->payment_status" size="sm" />
                        @endif
                    </div>

                    @if (!$hasItems)
                        <div class="py-10 px-4 text-center rounded-lg border border-dashed border-slate-200 bg-slate-50/50 space-y-2">
                            <div class="w-10 h-10 rounded-lg bg-white border border-slate-200/80 text-slate-400 flex items-center justify-center mx-auto shadow-2xs">
                                <i data-lucide="receipt" class="w-5 h-5"></i>
                            </div>
                            <p class="text-sm font-semibold text-slate-800">Rincian biaya sedang diproses</p>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto">
                                Estimasi rincian jasa dan sparepart akan tampil di sini setelah pemeriksaan teknisi selesai.
                            </p>
                        </div>
                    @else
                        <div class="space-y-4 sm:space-y-6">
                            @foreach ($itemGroups as $group)
                                <div class="space-y-2 sm:space-y-2.5">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-xs sm:text-sm font-semibold text-slate-800">{{ $group['title'] }}</h3>
                                        <span class="px-1.5 sm:px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px] sm:text-xs font-medium">
                                            {{ $group['items']->count() }}
                                        </span>
                                    </div>

                                    <div class="overflow-x-auto rounded-lg border border-slate-200/80">
                                        <table class="w-full text-left text-xs sm:text-sm tabular-nums">
                                            <thead class="bg-slate-50/80 text-slate-500 uppercase text-[10px] sm:text-xs font-semibold tracking-wider border-b border-slate-200/70">
                                                <tr>
                                                    <th class="py-2.5 sm:py-3 px-3 sm:px-4">{{ $group['colLabel'] }}</th>
                                                    @if ($group['isSparepart'])
                                                        <th class="py-2.5 sm:py-3 px-2.5 sm:px-3 text-center w-16 sm:w-24">Qty</th>
                                                    @endif
                                                    <th class="py-2.5 sm:py-3 px-3 sm:px-4 text-right w-28 sm:w-40">Biaya</th>
                                                </tr>
                                            </thead>
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($group['items'] as $item)
                                                    <tr class="hover:bg-slate-50/60 transition-colors">
                                                        <td class="py-2.5 sm:py-3.5 px-3 sm:px-4 font-medium text-slate-800">
                                                            {{ $item->name }}
                                                        </td>
                                                        @if ($group['isSparepart'])
                                                            <td class="py-2.5 sm:py-3.5 px-2.5 sm:px-3 text-center text-slate-600 whitespace-nowrap">
                                                                @if ($item->orderPart?->product)
                                                                    {{ $item->orderPart->quantity }} {{ $item->orderPart->product->unit ?? 'pcs' }}
                                                                @else
                                                                    1 pcs
                                                                @endif
                                                            </td>
                                                        @endif
                                                        <td class="py-2.5 sm:py-3.5 px-3 sm:px-4 text-right whitespace-nowrap">
                                                            <div class="font-semibold text-slate-900">
                                                                Rp {{ number_format($item->price, 0, ',', '.') }}
                                                            </div>
                                                            @if ($group['isSparepart'] && ($item->orderPart?->quantity ?? 1) > 1)
                                                                <div class="text-[11px] sm:text-xs font-normal text-slate-400">
                                                                    @ Rp {{ number_format($item->price / $item->orderPart->quantity, 0, ',', '.') }}
                                                                </div>
                                                            @endif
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

                    <!-- Cost Summary Footer (Read-Only) -->
                    @if ($hasItems)
                        <div class="bg-slate-50/80 p-3.5 sm:p-5 rounded-lg border border-slate-200/80 space-y-2.5 sm:space-y-3 text-xs sm:text-sm tabular-nums">
                            @if ($serviceItems->isNotEmpty() && $sparepartItems->isNotEmpty())
                                <div class="space-y-1.5 sm:space-y-2 pb-2.5 sm:pb-3 border-b border-slate-200/70 text-slate-600">
                                    <div class="flex justify-between items-center gap-4">
                                        <span>Subtotal Layanan</span>
                                        <span class="font-medium text-slate-800 whitespace-nowrap shrink-0">Rp {{ number_format($serviceItems->sum('price'), 0, ',', '.') }}</span>
                                    </div>
                                    <div class="flex justify-between items-center gap-4">
                                        <span>Subtotal Sparepart</span>
                                        <span class="font-medium text-slate-800 whitespace-nowrap shrink-0">Rp {{ number_format($sparepartItems->sum('price'), 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endif

                            <div class="flex justify-between items-center gap-4 text-slate-700">
                                <span class="font-medium">Total Biaya Servis</span>
                                <span class="font-semibold text-slate-900 text-sm sm:text-base whitespace-nowrap shrink-0">
                                    Rp {{ number_format($order->total_cost, 0, ',', '.') }}
                                </span>
                            </div>

                            @if (($order->paid_amount ?? 0) > 0)
                                <div class="flex justify-between items-center gap-4 text-slate-700">
                                    <span class="font-medium">Pembayaran Diterima</span>
                                    <span class="font-semibold text-emerald-700 whitespace-nowrap shrink-0">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            <div class="flex justify-between items-center gap-4 text-slate-900 pt-2.5 sm:pt-3 border-t border-slate-200/80">
                                <span class="font-bold">Sisa Tagihan</span>
                                <span class="font-bold text-sm sm:text-base whitespace-nowrap shrink-0 {{ $order->remaining_balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ $order->remaining_balance > 0 ? 'Rp ' . number_format($order->remaining_balance, 0, ',', '.') : 'Lunas (Rp 0)' }}
                                </span>
                            </div>

                            @if ($order->overpaid_amount > 0)
                                <div class="flex justify-between items-center gap-4 text-slate-800 pt-2.5 sm:pt-3 border-t border-slate-200/80">
                                    <span class="font-bold text-amber-700">Kembalian</span>
                                    <span class="font-bold text-sm sm:text-base text-amber-700 whitespace-nowrap shrink-0">
                                        Rp {{ number_format($order->overpaid_amount, 0, ',', '.') }}
                                    </span>
                                </div>
                            @endif

                            @if ($order->warranty_ends_at)
                                <div class="text-xs text-slate-500 pt-1 flex items-center justify-between gap-4">
                                    <span>Masa Garansi Toko</span>
                                    <span class="font-medium text-slate-700">s/d {{ $order->warranty_ends_at->isoFormat('D MMMM Y') }}</span>
                                </div>
                            @endif

                            @if ($successfulPayments->isNotEmpty() || ($order->paid_amount ?? 0) > 0)
                                <div class="pt-3 border-t border-slate-200/80 flex justify-end">
                                    <x-button
                                        type="button"
                                        variant="outline"
                                        icon="history"
                                        @click="showPaymentHistoryModal = true"
                                        class="w-full sm:w-auto"
                                    >
                                        Riwayat Pembayaran
                                    </x-button>
                                </div>
                            @endif
                        </div>
                    @endif
                </div>

                <!-- History Timeline Log -->
                <x-order.history-timeline :histories="$order->histories" :show-actor="false" />
            </div>
        </div>

        <!-- Modal: Riwayat Pembayaran (Read-Only) -->
        <x-modal
            show="showPaymentHistoryModal"
            close="showPaymentHistoryModal = false"
            escapeCondition="activeProofUrl === null"
            maxWidth="lg"
            bodyClass="bg-slate-50/70 space-y-3 tabular-nums"
        >
            <x-slot:header>
                <h3 class="text-base sm:text-lg font-bold text-slate-900 truncate">Riwayat Pembayaran</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Total diterima:
                    <span class="font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                </p>
            </x-slot:header>

            @forelse ($successfulPayments as $pmt)
                <x-card rounded="rounded-lg">
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                <x-badge variant="slate" size="sm">
                                    {{ $paymentMethodLabels[$pmt->payment_method] ?? strtoupper($pmt->payment_method) }}
                                </x-badge>
                                @if ($pmt->type === 'dp')
                                    <x-badge variant="warning" size="sm">DP</x-badge>
                                @endif
                            </div>
                            <span class="text-sm font-bold whitespace-nowrap shrink-0 text-emerald-600">
                                +Rp {{ number_format($pmt->amount, 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="space-y-1">
                            <p class="font-medium text-slate-800 leading-relaxed break-words">
                                {{ $pmt->notes ?: ($pmt->type === 'dp' ? 'Uang Muka (DP)' : 'Pembayaran Servis') }}
                            </p>
                            <p class="text-[11px] text-slate-400">
                                {{ $pmt->created_at->isoFormat('D MMM Y, HH:mm') }} WIB
                            </p>
                        </div>

                        @if ($pmt->proof_path)
                            <div class="pt-2.5 border-t border-slate-100">
                                <x-button
                                    type="button"
                                    variant="outline"
                                    icon="image"
                                    @click="activeProofUrl = '{{ asset('storage/' . $pmt->proof_path) }}'"
                                    class="w-full sm:w-auto"
                                >
                                    Lihat Bukti
                                </x-button>
                            </div>
                        @endif
                    </div>
                </x-card>
            @empty
                <x-card rounded="rounded-lg">
                    <div class="flex items-center justify-between text-xs">
                        <div class="space-y-0.5">
                            <span class="font-semibold text-slate-800">Pembayaran Awal / DP</span>
                            <div class="text-slate-500">Tercatat saat pembuatan order</div>
                        </div>
                        <span class="text-sm font-bold text-emerald-600">
                            +Rp {{ number_format($order->paid_amount, 0, ',', '.') }}
                        </span>
                    </div>
                </x-card>
            @endforelse

            <x-slot:footer>
                <x-button
                    type="button"
                    variant="secondary"
                    @click="showPaymentHistoryModal = false"
                    class="w-full sm:w-auto"
                >
                    Tutup
                </x-button>
            </x-slot:footer>
        </x-modal>

        <!-- Lightbox: Bukti Pembayaran -->
        <div
            x-show="activeProofUrl !== null"
            x-cloak
            class="fixed inset-0 z-60 overflow-y-auto"
            role="dialog"
            aria-modal="true"
        >
            <div class="fixed inset-0 bg-slate-950/80 transition-opacity" @click="activeProofUrl = null"></div>
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-6">
                <div
                    class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-2xl transition-all max-w-2xl w-full border border-slate-800/20"
                    @click.away="activeProofUrl = null"
                >
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-white">
                        <div class="flex items-center gap-2">
                            <i data-lucide="image" class="w-4 h-4 text-slate-500"></i>
                            <h3 class="text-base font-semibold text-slate-900">Bukti Pembayaran</h3>
                        </div>
                        <button
                            type="button"
                            @click="activeProofUrl = null"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors cursor-pointer"
                            aria-label="Tutup"
                        >
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                    <div class="p-3 sm:p-4 bg-slate-900 flex items-center justify-center min-h-[260px] max-h-[70vh] overflow-hidden">
                        <img :src="activeProofUrl" alt="Bukti Pembayaran" class="max-w-full max-h-[65vh] object-contain rounded-lg shadow-md" />
                    </div>
                    <div class="flex items-center justify-end gap-2 px-5 py-3.5 border-t border-slate-100 bg-white">
                        <x-button
                            type="button"
                            variant="secondary"
                            @click="activeProofUrl = null"
                            class="w-full sm:w-auto"
                        >
                            Tutup
                        </x-button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
