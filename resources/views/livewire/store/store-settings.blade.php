<div class="space-y-4 sm:space-y-6" x-data="{ section: $wire.entangle('activeSection') }">
    <div class="flex items-center gap-2.5">
        <a
            href="{{ route('menu') }}"
            wire:navigate
            class="lg:hidden inline-flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-200/60 active:bg-slate-200 transition-colors shrink-0"
            aria-label="Kembali ke Menu"
        >
            <i data-lucide="arrow-left" class="w-5 h-5"></i>
        </a>
        <h1 class="text-lg sm:text-2xl font-bold text-slate-900 tracking-tight truncate">Pengaturan Toko</h1>
    </div>

    <!-- Top Tab Navigation -->
    <div class="bg-white p-1.5 rounded-xl border border-slate-200/80 shadow-2xs sm:bg-transparent sm:p-0 sm:rounded-none sm:border-0 sm:border-b sm:border-slate-200 sm:shadow-none">
        <nav class="flex items-center gap-1 sm:gap-2 overflow-x-auto no-scrollbar sm:-mb-px" aria-label="Pengaturan Toko">
            @foreach ([
                ['id' => 'profile', 'label' => 'Profil Toko', 'icon' => 'store'],
                ['id' => 'warranty', 'label' => 'Garansi', 'icon' => 'shield-check'],
                ['id' => 'receipt', 'label' => 'Cetak Nota', 'icon' => 'printer'],
                ['id' => 'whatsapp', 'label' => 'Template WA', 'icon' => 'message-circle'],
                ['id' => 'tenant', 'label' => 'Info Tenant', 'icon' => 'building-2'],
            ] as $item)
                <button
                    type="button"
                    x-init="$nextTick(() => { if (section === '{{ $item['id'] }}') $el.scrollIntoView({ behavior: 'instant', inline: 'center', block: 'nearest' }) })"
                    @click="section = '{{ $item['id'] }}'; $el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' })"
                    class="inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-lg sm:rounded-none sm:border-b-2 text-xs sm:text-sm font-semibold whitespace-nowrap shrink-0 transition-all cursor-pointer"
                    :class="section === '{{ $item['id'] }}'
                        ? 'bg-primary-600 text-white shadow-xs sm:bg-transparent sm:text-primary-600 sm:border-primary-600 sm:shadow-none'
                        : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 sm:bg-transparent sm:hover:bg-transparent sm:text-slate-500 sm:hover:text-slate-800 sm:border-transparent sm:hover:border-slate-300'"
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $item['label'] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Section Content -->
    <form wire:submit="updateStore" novalidate>
        <fieldset class="min-w-0 space-y-6" @disabled(! app(\App\Services\TenantContext::class)->isOwner())>
            <!-- Section: Profil Toko -->
            <div x-show="section === 'profile' || !['profile', 'warranty', 'receipt', 'whatsapp', 'tenant'].includes(section)" x-cloak class="space-y-6">
                <x-card title="Logo Toko">
                    <div class="space-y-4">
                        <div class="flex items-center space-x-4">
                            <div class="w-16 h-16 bg-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                                @if ($logo)
                                    <img src="{{ $logo->temporaryUrl() }}" class="w-full h-full object-cover" alt="Preview Logo">
                                @elseif ($current_logo_path)
                                    <img src="{{ asset('storage/' . $current_logo_path) }}" class="w-full h-full object-cover" alt="Logo Toko">
                                @else
                                    <i data-lucide="image" class="w-7 h-7 text-slate-400"></i>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <x-button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    icon="upload"
                                    wire:click="$set('showLogoModal', true)"
                                >
                                    Unggah Logo
                                </x-button>
                                <p class="text-3xs text-slate-400 mt-1">PNG, JPG, max 2MB.</p>
                            </div>
                        </div>
                        @error('logo')
                            <p class="text-2xs text-rose-600 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </x-card>

                <x-card title="Informasi Identitas Toko" subtitle="Data dasar toko yang tampil di aplikasi dan nota pelanggan">
                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="sm:col-span-2">
                                <label for="name" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Toko / Usaha Servis</label>
                                <input
                                    wire:model="name"
                                    type="text"
                                    id="name"
                                    required
                                    class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors @error('name') border-rose-300 bg-rose-50/30 text-rose-900 @enderror"
                                >
                                @error('name')
                                    <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                                @enderror
                            </div>
                            <div>
                                <label for="store_code" class="block text-xs font-semibold text-slate-700 mb-1.5">Kode Toko</label>
                                <div class="relative">
                                    <input
                                        type="text"
                                        id="store_code"
                                        value="{{ strtoupper($store_code) }}"
                                        readonly
                                        disabled
                                        class="block w-full uppercase font-bold font-mono rounded-xl border border-slate-200 bg-slate-50 pl-4 pr-10 py-3 text-sm text-slate-600 cursor-not-allowed select-all"
                                    >
                                    <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="phone" class="block text-xs font-semibold text-slate-700 mb-1.5">No. Telepon / WhatsApp</label>
                                <input
                                    wire:model="phone"
                                    type="tel"
                                    id="phone"
                                    class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                >
                            </div>
                            <div>
                                <label for="email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email Toko</label>
                                <input
                                    wire:model="email"
                                    type="email"
                                    id="email"
                                    class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="address" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Konter</label>
                            <textarea
                                wire:model="address"
                                id="address"
                                rows="2"
                                class="block w-full rounded-xl border border-slate-200 p-4 text-sm text-slate-800 placeholder-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Garansi -->
            <div x-show="section === 'warranty'" x-cloak>
                <x-card title="Pengaturan Garansi Toko" subtitle="Konfigurasi masa garansi bawaan serta syarat & ketentuan klaim garansi servis">
                    <div class="space-y-5">
                        <div>
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-0.5 mb-2">
                                <label for="default_warranty_days" class="block text-xs font-semibold text-slate-700">Masa Garansi Bawaan (Hari)</label>
                                <span class="text-xs text-slate-400">Pilih cepat durasi:</span>
                            </div>

                            <!-- Preset duration buttons -->
                            <div x-data="{ warrantyDays: $wire.entangle('default_warranty_days') }" class="grid grid-cols-2 sm:grid-cols-3 gap-2 mb-3">
                                @foreach([0 => 'Tanpa Garansi (0)', 7 => '7 Hari (1 Mgg)', 14 => '14 Hari (2 Mgg)', 30 => '30 Hari (1 Bln)', 60 => '60 Hari (2 Bln)', 90 => '90 Hari (3 Bln)'] as $days => $label)
                                    <button
                                        type="button"
                                        @click="warrantyDays = {{ $days }}"
                                        class="px-3 py-2 text-xs font-medium rounded-lg border text-center transition cursor-pointer"
                                        :class="Number(warrantyDays) === {{ $days }} ? 'bg-primary-50 border-primary-400 text-primary-700 font-semibold ring-2 ring-primary-500/15' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="relative">
                                <input
                                    wire:model="default_warranty_days"
                                    type="number"
                                    inputmode="numeric"
                                    id="default_warranty_days"
                                    min="0"
                                    max="365"
                                    placeholder="30"
                                    class="block w-full rounded-xl border border-slate-200 pl-4 pr-14 py-2.5 sm:py-3 text-sm text-slate-800 font-bold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                >
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400">Hari</span>
                            </div>
                            @error('default_warranty_days')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">Masa garansi bawaan yang otomatis diterapkan saat membuat nota order baru atau memilih layanan.</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label for="warranty_terms" class="block text-xs font-semibold text-slate-700">Syarat & Ketentuan Garansi (S&K)</label>
                                <button
                                    type="button"
                                    wire:click="loadDefaultWarrantyTerms"
                                    class="text-xs font-semibold text-primary-600 hover:text-primary-700 bg-primary-50/70 sm:bg-transparent px-2.5 py-1 sm:p-0 rounded-md hover:underline inline-flex items-center gap-1.5 cursor-pointer"
                                    title="Muat template standar ketentuan garansi"
                                >
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>Template Standar</span>
                                </button>
                            </div>
                            <textarea
                                wire:model="warranty_terms"
                                id="warranty_terms"
                                rows="6"
                                placeholder="Tuliskan syarat klaim garansi toko Anda..."
                                class="block w-full rounded-xl border border-slate-200 p-3.5 sm:p-4 text-sm text-slate-800 leading-relaxed focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                            @error('warranty_terms')
                                <p class="mt-1.5 text-xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-xs text-slate-500 leading-relaxed">Ketentuan ini akan otomatis dicetak pada nota servis pelanggan dan halaman pelacakan status perbaikan online.</p>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Cetak Nota -->
            <div x-show="section === 'receipt'" x-cloak class="space-y-6">
                <x-card title="Kustomisasi Cetak Nota & Struk" subtitle="Pengaturan umum untuk Nota Servis dan Tanda Terima (Thermal, A5, & A4)">
                    <div class="space-y-4">
                        @php
                            $lockedReceiptFeature = collect(['receipt_header', 'receipt_footer', 'receipt_theme_color', 'receipt_logo', 'remove_branding'])
                                ->first(fn ($key) => ! $features[$key]);
                        @endphp
                        @if ($lockedReceiptFeature)
                            <p class="text-xs text-slate-600">Coba tampilan nota Pro di bawah. Perubahan bertanda Pratinjau Pro hanya tampil di sini dan tidak disimpan.</p>
                        @endif

                        <x-plan-setting feature="receipt_header" :allowed="$features['receipt_header']">
                            <label for="receipt_header" class="block text-xs font-semibold text-slate-700 mb-1.5">Judul / Header Nota</label>
                            <input
                                wire:model.live.debounce.300ms="receipt_header"
                                type="text"
                                id="receipt_header"
                                placeholder="Contoh: Maju Cell - Servis Bergaransi"
                                class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            >
                        </x-plan-setting>

                        <x-plan-setting feature="receipt_footer" :allowed="$features['receipt_footer']">
                            <label for="receipt_footer" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Kaki / Footer Nota</label>
                            <textarea
                                wire:model.live.debounce.300ms="receipt_footer"
                                id="receipt_footer"
                                rows="2"
                                placeholder="Barang yang diservis wajib diambil maksimal 30 hari..."
                                class="block w-full rounded-xl border border-slate-200 p-4 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                        </x-plan-setting>

                        <div>
                            <label for="thermal_paper_width" class="block text-xs font-semibold text-slate-700 mb-1.5">Ukuran Kertas Thermal Struk</label>
                            <select
                                wire:model="thermal_paper_width"
                                id="thermal_paper_width"
                                class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            >
                                <option value="58">58 mm (Printer Kasir Mini)</option>
                                <option value="80">80 mm (Printer Standar)</option>
                            </select>
                        </div>

                        <x-plan-setting feature="receipt_theme_color" :allowed="$features['receipt_theme_color']">
                            <label class="block text-xs font-semibold text-slate-700 mb-2">Warna Tema Invoice / Nota</label>
                            @php
                                $themePresets = [
                                    '#0f172a' => 'Hitam',
                                    '#2563eb' => 'Biru',
                                    '#059669' => 'Hijau',
                                    '#dc2626' => 'Merah',
                                    '#7c3aed' => 'Ungu',
                                    '#ea580c' => 'Oranye',
                                ];
                            @endphp
                            <div class="flex flex-wrap items-center gap-2.5">
                                @foreach ($themePresets as $hex => $label)
                                    <button
                                        type="button"
                                        wire:click="$set('receipt_theme_color', '{{ $hex }}')"
                                        title="{{ $label }}"
                                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border text-xs font-semibold transition cursor-pointer {{ strtolower($receipt_theme_color) === $hex ? 'border-slate-900 bg-slate-50 ring-2 ring-slate-900/10' : 'border-slate-200 bg-white hover:bg-slate-50' }}"
                                    >
                                        <span class="w-4 h-4 rounded-full shrink-0 border border-black/10" style="background-color: {{ $hex }};"></span>
                                        <span class="text-slate-700">{{ $label }}</span>
                                    </button>
                                @endforeach

                                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer transition">
                                    <input
                                        type="color"
                                        wire:model.live="receipt_theme_color"
                                        class="w-4 h-4 p-0 border-0 bg-transparent cursor-pointer rounded"
                                    >
                                    <span>Kustom</span>
                                </label>
                            </div>
                            @error('receipt_theme_color')
                                <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror

                            <!-- Mini preview -->
                            <div class="mt-3 p-4 rounded-xl border border-slate-200 bg-slate-50/50 text-center">
                                <p class="text-base font-bold uppercase tracking-tight" style="color: {{ $receipt_theme_color ?: '#0f172a' }};">
                                    {{ $name ?: 'Nama Toko' }}
                                </p>
                                <p class="text-2xs text-slate-500 mt-0.5">Pratinjau warna teks header pada nota Thermal, A5, & A4</p>
                            </div>
                        </x-plan-setting>

                        <div class="pt-2 border-t border-slate-100 space-y-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Bagian yang Ditampilkan (Nota Servis &amp; Tanda Terima)</label>
                                <p class="mt-0.5 text-2xs text-slate-400">Hapus centang jika tidak ingin menampilkan bagian tersebut saat mencetak.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input type="checkbox" wire:model.live="print_show_customer_info" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span class="text-xs font-medium text-slate-800">Informasi Pelanggan</span>
                                </label>
                                <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input type="checkbox" wire:model.live="print_show_device_info" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span class="text-xs font-medium text-slate-800">Identitas Perangkat</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </x-card>

                <!-- Card 2: Khusus Tanda Terima -->
                <x-card title="Khusus Tanda Terima Servis" subtitle="Redaksi dan bagian yang hanya berlaku pada lembar Tanda Terima">
                    <div class="space-y-4">
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label for="intake_terms" class="block text-xs font-semibold text-slate-700">Ketentuan Penyerahan Unit</label>
                                <button
                                    type="button"
                                    wire:click="loadDefaultIntakeTerms"
                                    class="text-xs font-semibold text-primary-600 hover:text-primary-700 bg-primary-50/70 sm:bg-transparent px-2.5 py-1 sm:p-0 rounded-md hover:underline inline-flex items-center gap-1.5 cursor-pointer"
                                    title="Muat template standar ketentuan penyerahan unit"
                                >
                                    <i data-lucide="rotate-ccw" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span>Template Standar</span>
                                </button>
                            </div>
                            <textarea
                                wire:model.live.debounce.300ms="intake_terms"
                                id="intake_terms"
                                rows="4"
                                placeholder="Tuliskan ketentuan penyerahan unit pada tanda terima..."
                                class="block w-full rounded-xl border border-slate-200 p-4 text-xs sm:text-sm text-slate-800 leading-relaxed focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                            @error('intake_terms')
                                <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-2xs text-slate-400">Ketentuan ini otomatis dicetak pada lembar Tanda Terima Servis (format A4, A5, dan Thermal).</p>
                        </div>

                        <div class="pt-2 border-t border-slate-100 space-y-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Bagian yang Ditampilkan (Khusus Tanda Terima)</label>
                                <p class="mt-0.5 text-2xs text-slate-400">Hapus centang jika tidak ingin menampilkan bagian tersebut pada Tanda Terima.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input type="checkbox" wire:model.live="print_show_physical_condition" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span class="text-xs font-medium text-slate-800">Kondisi Fisik Awal Saat Diterima</span>
                                </label>
                                <label class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60 hover:bg-slate-50 cursor-pointer transition-colors">
                                    <input type="checkbox" wire:model.live="print_show_intake_terms" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                                    <span class="text-xs font-medium text-slate-800">Ketentuan Penyerahan Unit</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </x-card>

                <!-- Card 3: Live Preview Cetak Nota / Tanda Terima (A4) -->
                <x-card title="Pratinjau Dokumen Cetak" subtitle="Tampilan langsung menyesuaikan pengaturan di atas (contoh format A4)">
                    <div x-data="{ previewType: 'receipt', previewPro: false }" class="space-y-4">
                        @if (! $features['remove_branding'] || (! $features['receipt_logo'] && $current_logo_path))
                            <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                                <input type="checkbox" x-model="previewPro" class="rounded border-slate-300 text-primary-600">
                                Pratinjau Pro{{ ! $features['receipt_logo'] && $current_logo_path ? ' dengan logo toko' : '' }}{{ ! $features['remove_branding'] ? ' tanpa merek Semapon' : '' }}
                            </label>
                        @endif
                        <div class="inline-flex items-center rounded-lg bg-slate-100 p-1 border border-slate-200">
                            <button
                                type="button"
                                @click="previewType = 'receipt'"
                                class="h-8 px-3.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                                :class="previewType === 'receipt' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            >
                                Nota Servis
                            </button>
                            <button
                                type="button"
                                @click="previewType = 'intake'"
                                class="h-8 px-3.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                                :class="previewType === 'intake' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                            >
                                Tanda Terima
                            </button>
                        </div>

                        @php
                            $previewTheme = $receipt_theme_color ?: '#0f172a';
                            $previewTitle = trim((string) $receipt_header) ?: ($name ?: 'Nama Toko');
                            $previewIntakeLines = array_values(array_filter(array_map('trim', explode("\n", (string) $intake_terms))));
                            $previewWarrantyLines = array_values(array_filter(array_map('trim', explode("\n", (string) $warranty_terms))));
                        @endphp

                        <div class="bg-slate-100 p-3 sm:p-5 rounded-xl border border-slate-200/80 overflow-x-auto">
                            <div class="min-w-[560px] max-w-3xl mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6 sm:p-8 text-slate-900 leading-snug tabular-nums">
                                <!-- 1. Kop Surat -->
                                <div class="pb-4 border-b border-slate-200 flex items-center justify-between gap-6">
                                    <div class="flex items-center gap-4 min-w-0 flex-1">
                                        @if ($current_logo_path)
                                            <img
                                                src="{{ asset('storage/' . $current_logo_path) }}"
                                                @unless ($features['receipt_logo']) x-show="previewPro" @endunless
                                                alt="{{ $name }}"
                                                class="w-14 h-14 object-contain shrink-0"
                                            >
                                        @endif
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500 leading-tight"
                                                x-text="previewType === 'intake' ? 'TANDA TERIMA SERVIS' : 'NOTA SERVIS'">
                                                NOTA SERVIS
                                            </p>
                                            <h4 class="text-lg sm:text-xl font-extrabold uppercase tracking-tight leading-tight mt-0.5" style="color: {{ $previewTheme }};">
                                                {{ $previewTitle }}
                                            </h4>
                                            @if ($address)
                                                <p class="text-[10.5px] text-slate-600 mt-1 leading-snug">{{ $address }}</p>
                                            @endif
                                            @if ($phone || $email)
                                                <p class="text-[10.5px] text-slate-600 mt-0.5 leading-snug">
                                                    @if ($phone)
                                                        <span class="whitespace-nowrap">Telp/WA: {{ $phone }}</span>
                                                    @endif
                                                    @if ($phone && $email)
                                                        <span class="mx-1.5 text-slate-300">|</span>
                                                    @endif
                                                    @if ($email)
                                                        <span class="whitespace-nowrap">{{ $email }}</span>
                                                    @endif
                                                </p>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="text-right shrink-0">
                                        <p class="text-sm font-extrabold tracking-tight leading-tight" style="color: {{ $previewTheme }};">
                                            #ORD-261229-CONTOH
                                        </p>
                                        <p class="text-[10.5px] text-slate-600 mt-0.5">
                                            Tgl: {{ now()->isoFormat('D MMMM Y') }}
                                        </p>
                                    </div>
                                </div>

                                <!-- Banner Lacak Status -->
                                <div class="py-2 px-3 my-3 bg-slate-50 border border-slate-200/90 rounded-lg flex items-center justify-between gap-4">
                                    <div class="min-w-0">
                                        <span class="block font-bold text-slate-900 uppercase tracking-wider text-[9.5px]">Lacak Status Servis Online</span>
                                        <p class="text-[10.5px] font-medium text-slate-900 mt-0.5">{{ url('/track/ORD-261229-CONTOH') }}</p>
                                        <p class="text-[9.5px] text-slate-500 mt-0.5">Scan QR di samping untuk memantau progres perbaikan &amp; masa garansi secara real-time.</p>
                                    </div>
                                    <div class="w-11 h-11 bg-white p-1.5 rounded-lg border border-slate-200 flex items-center justify-center shrink-0 text-slate-700">
                                        <i data-lucide="qr-code" class="w-7 h-7"></i>
                                    </div>
                                </div>

                                <!-- 2. Informasi Pelanggan & Perangkat -->
                                @if ($print_show_customer_info || $print_show_device_info)
                                    <div class="grid {{ ($print_show_customer_info && $print_show_device_info) ? 'grid-cols-2' : 'grid-cols-1' }} gap-5 py-3 border-b border-slate-200 text-xs">
                                        @if ($print_show_customer_info)
                                            <div>
                                                <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: {{ $previewTheme }};">Informasi Pelanggan</h5>
                                                <dl class="space-y-1 text-[11px]">
                                                    <div class="grid grid-cols-[80px_1fr] gap-2">
                                                        <dt class="text-slate-500">Pelanggan</dt>
                                                        <dd class="font-semibold text-slate-900">Budi Santoso</dd>
                                                    </div>
                                                    <div class="grid grid-cols-[80px_1fr] gap-2">
                                                        <dt class="text-slate-500">No. Telepon</dt>
                                                        <dd class="font-medium text-slate-900">081234567890</dd>
                                                    </div>
                                                </dl>
                                            </div>
                                        @endif

                                        @if ($print_show_device_info)
                                            <div class="{{ $print_show_customer_info ? 'border-l border-slate-200 pl-5' : '' }}">
                                                <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: {{ $previewTheme }};">Identitas Perangkat</h5>
                                                <dl class="space-y-1 text-[11px]">
                                                    <div class="grid grid-cols-[80px_1fr] gap-2">
                                                        <dt class="text-slate-500">Perangkat</dt>
                                                        <dd class="font-semibold text-slate-900">Samsung Galaxy A54 5G</dd>
                                                    </div>
                                                    <div class="grid grid-cols-[80px_1fr] gap-2">
                                                        <dt class="text-slate-500">IMEI / SN</dt>
                                                        <dd class="font-mono text-slate-900">354812098765432</dd>
                                                    </div>
                                                </dl>
                                            </div>
                                        @endif
                                    </div>
                                @endif

                                <!-- Mode: NOTA SERVIS -->
                                <div x-show="previewType === 'receipt'" class="divide-y divide-slate-200">
                                    <div class="py-3">
                                        <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: {{ $previewTheme }};">Rincian Perbaikan &amp; Suku Cadang</h5>
                                        <div class="border border-slate-200 rounded-lg overflow-hidden">
                                            <table class="w-full text-[11px] text-left">
                                                <thead class="bg-slate-50 text-slate-500 uppercase text-[9.5px] border-b border-slate-200 font-bold">
                                                    <tr>
                                                        <th class="py-1.5 px-3 w-10 text-center">No</th>
                                                        <th class="py-1.5 px-3">Deskripsi Layanan / Sparepart</th>
                                                        <th class="py-1.5 px-3 text-right w-32">Biaya</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <tr>
                                                        <td class="py-1.5 px-3 text-center text-slate-500">1</td>
                                                        <td class="py-1.5 px-3 font-medium text-slate-900">Jasa Ganti LCD</td>
                                                        <td class="py-1.5 px-3 text-right font-semibold text-slate-900">Rp 150.000</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="py-3 grid grid-cols-2 gap-5 text-[11px]">
                                        <div class="space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <h5 class="text-[10.5px] font-bold uppercase tracking-wider" style="color: {{ $previewTheme }};">Ketentuan Servis &amp; Garansi</h5>
                                                <span class="px-2 py-0.5 rounded text-[9.5px] font-bold uppercase border border-slate-300 bg-slate-50 text-slate-900">
                                                    {{ $default_warranty_days > 0 ? "Garansi {$default_warranty_days} Hari" : 'Tanpa Garansi' }}
                                                </span>
                                            </div>
                                            @if (! empty($previewWarrantyLines))
                                                <div class="space-y-0.5 text-[10px] text-slate-500 leading-relaxed">
                                                    @foreach (array_slice($previewWarrantyLines, 0, 3) as $line)
                                                        <p>{{ $line }}</p>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                        <div class="bg-slate-50 p-3 rounded-lg border border-slate-200 space-y-1.5 self-start">
                                            <h5 class="text-[10.5px] font-bold uppercase tracking-wider" style="color: {{ $previewTheme }};">Ringkasan Pembayaran</h5>
                                            <div class="flex justify-between text-slate-500">
                                                <span>Total Biaya</span>
                                                <span class="font-bold text-slate-900">Rp 150.000</span>
                                            </div>
                                            <div class="flex justify-between items-center pt-1.5 border-t border-slate-200">
                                                <span class="font-bold text-slate-900">Status Tagihan</span>
                                                <span class="px-2 py-0.5 rounded border border-emerald-600 bg-emerald-50 text-emerald-700 font-extrabold uppercase text-[10px]">LUNAS</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Mode: TANDA TERIMA -->
                                <div x-show="previewType === 'intake'" x-cloak class="divide-y divide-slate-200">
                                    <div class="py-3 space-y-2.5 text-[11px]">
                                        <div>
                                            <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1" style="color: {{ $previewTheme }};">Keluhan &amp; Masalah Unit</h5>
                                            <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-900">Layar retak dan sentuhan tidak responsif.</div>
                                        </div>
                                        @if ($print_show_physical_condition)
                                            <div>
                                                <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1" style="color: {{ $previewTheme }};">Kondisi Fisik Awal Saat Diterima</h5>
                                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                                    <table class="w-full text-[11px] text-left">
                                                        <tbody class="divide-y divide-slate-100">
                                                            <tr>
                                                                <td class="py-1.5 px-3 text-slate-500 w-1/2">Kaca Layar</td>
                                                                <td class="py-1.5 px-3 font-medium text-slate-900 w-1/2">Retak Rambut</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                    @if ($print_show_intake_terms)
                                        <div class="py-3">
                                            <h5 class="text-[10.5px] font-bold uppercase tracking-wider mb-1.5" style="color: {{ $previewTheme }};">Ketentuan Penyerahan Unit</h5>
                                            <div class="space-y-1 text-[10px] text-slate-500 leading-relaxed">
                                                @forelse ($previewIntakeLines as $line)
                                                    <p>{{ $line }}</p>
                                                @empty
                                                    <p>1. Tanda terima ini adalah bukti sah penyerahan &amp; kepemilikan saat pengambilan unit.</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endif
                                </div>

                                <!-- 3. Tanda Tangan & Footer -->
                                <div class="pt-3 border-t border-slate-200">
                                    <div class="grid grid-cols-2 gap-10 text-center text-[10.5px]">
                                        <div>
                                            <p class="font-semibold text-slate-500" x-text="previewType === 'intake' ? 'Petugas Penerima Toko' : 'Hormat Kami, Teknisi / Kasir'">Hormat Kami, Teknisi / Kasir</p>
                                            <div class="h-10 border-b border-slate-400 max-w-[160px] mx-auto"></div>
                                            <p class="mt-1 font-bold text-slate-900">........................</p>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-slate-500">Pelanggan</p>
                                            <div class="h-10 border-b border-slate-400 max-w-[160px] mx-auto"></div>
                                            <p class="mt-1 font-bold text-slate-900">........................</p>
                                        </div>
                                    </div>
                                    @if ($receipt_footer)
                                        <p class="mt-3 pt-2 border-t border-dashed border-slate-200 text-center text-[10px] text-slate-500">{{ $receipt_footer }}@unless ($features['remove_branding'])<span x-show="!previewPro"> · Dibuat dengan Semapon</span>@endunless</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Template WA -->
            <div x-show="section === 'whatsapp'" x-cloak class="space-y-6">
                <x-card rounded="rounded-lg" title="Template Chat WhatsApp">
                    <div
                        class="space-y-4"
                        x-data="{
                            tpl: $wire.entangle('whatsapp_template'),
                            insertVar(token) {
                                const el = $refs.waTextarea;
                                if (!el) {
                                    this.tpl = (this.tpl || '') + token;
                                    return;
                                }
                                const start = el.selectionStart ?? (this.tpl || '').length;
                                const end = el.selectionEnd ?? start;
                                const text = this.tpl || '';
                                this.tpl = text.slice(0, start) + token + text.slice(end);
                                $nextTick(() => {
                                    el.focus();
                                    el.setSelectionRange(start + token.length, start + token.length);
                                });
                            },
                            get previewHtml() {
                                const raw = (this.tpl || '')
                                    .replaceAll('{nama_pelanggan}', 'Budi Santoso')
                                    .replaceAll('{perangkat}', 'iPhone 13 (128 GB)')
                                    .replaceAll('{no_order}', 'ORD-261227-8K4M2P9X')
                                    .replaceAll('{status}', 'Siap Diambil')
                                    .replaceAll('{total_biaya}', 'Rp 350.000')
                                    .replaceAll('{sisa_tagihan}', 'Rp 250.000')
                                    .replaceAll('{link_tracking}', '{{ url('/track/ORD-261227-8K4M2P9X') }}')
                                    .replaceAll('{nama_toko}', @js($name ?: 'Toko Servis Anda'));

                                const escaped = raw
                                    .replaceAll('&', '&amp;')
                                    .replaceAll('<', '&lt;')
                                    .replaceAll('>', '&gt;');

                                return escaped
                                    .replace(/\*([^\*\n]+)\*/g, '<b>$1</b>')
                                    .replace(/_([^_\n]+)_/g, '<i>$1</i>')
                                    .replace(/~([^~\n]+)~/g, '<del>$1</del>')
                                    .replace(/(https?:\/\/[^\s<]+)/g, '<u>$1</u>')
                                    .replace(/\n/g, '<br>');
                            }
                        }"
                    >
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                            <!-- Kiri: Isi Template Pesan & Variabel Otomatis -->
                            <x-plan-setting feature="whatsapp_template" :allowed="$features['whatsapp_template']">
                                <div class="mb-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                        <label for="whatsapp_template" class="block text-xs font-semibold text-slate-700">Isi Template Pesan</label>
                                        <button
                                            type="button"
                                            wire:click="loadDefaultWhatsappTemplate"
                                            class="text-xs font-semibold text-primary-600 hover:text-primary-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                        >
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            <span>Gunakan Template Standar</span>
                                        </button>

                                    </div>
                                    <textarea
                                        x-ref="waTextarea"
                                        x-model="tpl"
                                        id="whatsapp_template"
                                        rows="10"
                                        placeholder="Tuliskan template chat WhatsApp toko Anda..."
                                        class="block w-full min-h-56 rounded-lg border border-slate-200 p-4 text-xs sm:text-sm text-slate-800 leading-relaxed focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                    ></textarea>
                                    @error('whatsapp_template')
                                        <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="space-y-2">
                                    <span class="block text-2xs font-medium text-slate-500">Klik untuk menyisipkan variabel otomatis:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ([
                                            '{nama_pelanggan}' => 'Nama Pelanggan',
                                            '{perangkat}' => 'Perangkat',
                                            '{no_order}' => 'No. Order',
                                            '{status}' => 'Status',
                                            '{total_biaya}' => 'Total Biaya',
                                            '{sisa_tagihan}' => 'Sisa Tagihan',
                                            '{link_tracking}' => 'Link Tracking',
                                            '{nama_toko}' => 'Nama Toko',
                                        ] as $token => $label)
                                            <button
                                                type="button"
                                                @click="insertVar('{{ $token }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-200 bg-slate-50 hover:bg-primary-50 hover:border-primary-300 hover:text-primary-700 text-2xs font-medium text-slate-700 transition cursor-pointer"
                                                title="Sisipkan {{ $token }} ({{ $label }})"
                                            >
                                                <span class="font-mono text-primary-600">{{ $token }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </x-plan-setting>

                            <!-- Kanan: Pratinjau Chat WhatsApp -->
                            <div class="rounded-lg overflow-hidden border border-slate-200 shadow-2xs">
                                <!-- WA Header -->
                                <div class="bg-[#075e54] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                    <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                                        <x-whatsapp-icon class="w-4 h-4 text-white" />
                                    </div>
                                    <div class="min-w-0 leading-tight">
                                        <p class="text-xs font-semibold truncate">Budi Santoso</p>
                                        <p class="text-[10px] text-emerald-100/90">Pratinjau Pesan WhatsApp</p>
                                    </div>
                                </div>

                                <!-- WA Chat Canvas -->
                                <div class="bg-[#efeae2] p-4 sm:p-5">
                                    <div class="max-w-md ml-auto bg-[#d9fdd3] text-[#111b21] rounded-lg rounded-tr-none px-3.5 py-2.5 shadow-xs border border-black/5">
                                        <div class="text-xs leading-relaxed break-words [&_b]:font-semibold [&_b]:text-slate-900 [&_u]:text-[#027eb5] [&_u]:break-all" x-html="previewHtml"></div>
                                        <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-slate-500 tabular-nums">
                                            <span>{{ now()->format('H:i') }}</span>
                                            <svg class="w-3.5 h-3.5 text-[#53bdeb]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-card>

                <x-card rounded="rounded-lg" title="Template Pesan Tagihan (Invoice) WhatsApp">
                    <div
                        class="space-y-4"
                        x-data="{
                            tpl: $wire.entangle('whatsapp_invoice_template'),
                            insertVar(token) {
                                const el = $refs.waInvoiceTextarea;
                                if (!el) {
                                    this.tpl = (this.tpl || '') + token;
                                    return;
                                }
                                const start = el.selectionStart ?? (this.tpl || '').length;
                                const end = el.selectionEnd ?? start;
                                const text = this.tpl || '';
                                this.tpl = text.slice(0, start) + token + text.slice(end);
                                $nextTick(() => {
                                    el.focus();
                                    el.setSelectionRange(start + token.length, start + token.length);
                                });
                            },
                            get previewHtml() {
                                const raw = (this.tpl || '')
                                    .replaceAll('{nama_pelanggan}', 'Budi Santoso')
                                    .replaceAll('{perangkat}', 'iPhone 13 (128 GB)')
                                    .replaceAll('{no_order}', 'ORD-261227-8K4M2P9X')
                                    .replaceAll('{rincian_biaya}', '- Ganti Baterai Original: Rp 350.000')
                                    .replaceAll('{total_biaya}', 'Rp 350.000')
                                    .replaceAll('{sudah_dibayar}', 'Rp 100.000')
                                    .replaceAll('{sisa_tagihan}', 'Rp 250.000')
                                    .replaceAll('{status_tagihan}', 'Sisa Tagihan: Rp 250.000')
                                    .replaceAll('{link_tracking}', '{{ url('/track/ORD-261227-8K4M2P9X') }}')
                                    .replaceAll('{nama_toko}', @js($name ?: 'Toko Servis Anda'));

                                const escaped = raw
                                    .replaceAll('&', '&amp;')
                                    .replaceAll('<', '&lt;')
                                    .replaceAll('>', '&gt;');

                                return escaped
                                    .replace(/\*([^\*\n]+)\*/g, '<b>$1</b>')
                                    .replace(/_([^_\n]+)_/g, '<i>$1</i>')
                                    .replace(/~([^~\n]+)~/g, '<del>$1</del>')
                                    .replace(/(https?:\/\/[^\s<]+)/g, '<u>$1</u>')
                                    .replace(/\n/g, '<br>');
                            }
                        }"
                    >
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                            <!-- Kiri: Isi Template Tagihan & Variabel -->
                            <x-plan-setting feature="whatsapp_template" :allowed="$features['whatsapp_template']">
                                <div class="mb-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                                        <label for="whatsapp_invoice_template" class="block text-xs font-semibold text-slate-700">Isi Template Tagihan</label>
                                        <button
                                            type="button"
                                            wire:click="loadDefaultWhatsappInvoiceTemplate"
                                            class="text-xs font-semibold text-primary-600 hover:text-primary-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                        >
                                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                            <span>Gunakan Template Standar</span>
                                        </button>
                                    </div>
                                    <textarea
                                        x-ref="waInvoiceTextarea"
                                        x-model="tpl"
                                        id="whatsapp_invoice_template"
                                        rows="11"
                                        placeholder="Tuliskan template pesan tagihan WhatsApp toko Anda..."
                                        class="block w-full min-h-56 rounded-lg border border-slate-200 p-4 text-xs sm:text-sm text-slate-800 leading-relaxed focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                    ></textarea>
                                    @error('whatsapp_invoice_template')
                                        <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="space-y-2">
                                    <span class="block text-2xs font-medium text-slate-500">Klik untuk menyisipkan variabel otomatis:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ([
                                            '{nama_pelanggan}' => 'Nama Pelanggan',
                                            '{perangkat}' => 'Perangkat',
                                            '{no_order}' => 'No. Order',
                                            '{rincian_biaya}' => 'Daftar Rincian Biaya',
                                            '{total_biaya}' => 'Total Biaya',
                                            '{sudah_dibayar}' => 'Sudah Dibayar',
                                            '{sisa_tagihan}' => 'Sisa Tagihan',
                                            '{status_tagihan}' => 'Status / Sisa Tagihan',
                                            '{link_tracking}' => 'Link Tracking',
                                            '{nama_toko}' => 'Nama Toko',
                                        ] as $token => $label)
                                            <button
                                                type="button"
                                                @click="insertVar('{{ $token }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md border border-slate-200 bg-slate-50 hover:bg-primary-50 hover:border-primary-300 hover:text-primary-700 text-2xs font-medium text-slate-700 transition cursor-pointer"
                                                title="Sisipkan {{ $token }} ({{ $label }})"
                                            >
                                                <span class="font-mono text-primary-600">{{ $token }}</span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </x-plan-setting>

                            <!-- Kanan: Pratinjau Chat Tagihan WhatsApp -->
                            <div class="rounded-lg overflow-hidden border border-slate-200 shadow-2xs">
                                <div class="bg-[#075e54] px-4 py-2.5 flex items-center gap-2.5 text-white">
                                    <div class="w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0">
                                        <x-whatsapp-icon class="w-4 h-4 text-white" />
                                    </div>
                                    <div class="min-w-0 leading-tight">
                                        <p class="text-xs font-semibold truncate">Budi Santoso</p>
                                        <p class="text-[10px] text-emerald-100/90">Pratinjau Pesan Tagihan</p>
                                    </div>
                                </div>

                                <div class="bg-[#efeae2] p-4 sm:p-5">
                                    <div class="max-w-md ml-auto bg-[#d9fdd3] text-[#111b21] rounded-lg rounded-tr-none px-3.5 py-2.5 shadow-xs border border-black/5">
                                        <div class="text-xs leading-relaxed break-words [&_b]:font-semibold [&_b]:text-slate-900 [&_u]:text-[#027eb5] [&_u]:break-all" x-html="previewHtml"></div>
                                        <div class="mt-1 flex items-center justify-end gap-1 text-[10px] text-slate-500 tabular-nums">
                                            <span>{{ now()->format('H:i') }}</span>
                                            <svg class="w-3.5 h-3.5 text-[#53bdeb]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Info Tenant -->
            <div x-show="section === 'tenant'" x-cloak>
                <x-card title="Identitas Tenant" subtitle="Informasi teknis dan status paket toko Anda">
                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="flex items-center justify-between gap-3 py-2.5 first:pt-0">
                            <span class="text-slate-500 shrink-0">Slug Toko</span>
                            <span class="font-medium text-slate-800 bg-slate-100 px-2 py-0.5 rounded-md text-xs truncate">{{ $store->slug ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-slate-500 shrink-0">Paket Langganan</span>
                            <x-badge variant="info">{{ $store?->getPlanModel()?->name ?? 'Free' }}</x-badge>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2.5">
                            <span class="text-slate-500 shrink-0">Status Toko</span>
                            <x-badge variant="success">{{ ucfirst($store->status ?? 'Aktif') }}</x-badge>
                        </div>
                        <div class="flex items-center justify-between gap-3 py-2.5 last:pb-0">
                            <span class="text-slate-500 shrink-0">Store ULID</span>
                            <span class="text-xs text-slate-600 font-mono truncate">{{ $store->id ?? '-' }}</span>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Save Button (only for editable sections) -->
            @unless ($features['whatsapp_template'])
                <div x-show="section === 'whatsapp'" x-cloak class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
                    <p class="text-xs text-slate-600">Coba template dan variabel pesan. Untuk menyimpan, gunakan paket Pro.</p>
                    <x-button icon="lock" x-on:click="$dispatch('plan-limit', { feature: 'whatsapp_template' })">Simpan Template WA</x-button>
                </div>
            @endunless
            <div x-show="section !== 'tenant' && (section !== 'whatsapp' || @js($features['whatsapp_template']))" x-cloak class="flex flex-col gap-3 sm:flex-row sm:justify-end">
                @if ($lockedReceiptFeature)
                    <div x-show="section === 'receipt'">
                        <x-button variant="outline" icon="lock" class="w-full sm:w-auto" x-on:click="$dispatch('plan-limit', { feature: '{{ $lockedReceiptFeature }}' })">
                            Simpan Kustomisasi Pro
                        </x-button>
                    </div>
                @endif
                <x-button
                    type="submit"
                    variant="primary"
                    size="md"
                    loading="updateStore"
                    icon="save"
                    class="w-full sm:w-auto"
                >
                    @if ($lockedReceiptFeature)
                        <span x-text="section === 'receipt' ? 'Simpan Pengaturan Dasar' : 'Simpan Pengaturan'">Simpan Pengaturan</span>
                    @else
                        Simpan Pengaturan
                    @endif
                </x-button>
            </div>
        </fieldset>
    </form>

    <!-- Modal Ubah Logo Toko (Crop 1:1) -->
    @if ($showLogoModal)
        <x-modal
            wire:key="modal-store-logo"
            close="$wire.set('showLogoModal', false)"
            title="Ubah Logo Toko"
            subtitle="Rasio wajib 1:1 (persegi)"
            maxWidth="md"
            x-data="{
                src: null,
                imgW: 0,
                imgH: 0,
                box: 256,
                zoom: 1,
                offsetX: 0,
                offsetY: 0,
                dragging: false,
                startX: 0,
                startY: 0,
                saving: false,
                localError: '',
                get baseScale() {
                    if (!this.imgW || !this.imgH) return 1;
                    return Math.max(this.box / this.imgW, this.box / this.imgH);
                },
                get scale() {
                    return this.baseScale * this.zoom;
                },
                clampOffsets() {
                    const dispW = this.imgW * this.scale;
                    const dispH = this.imgH * this.scale;
                    const maxX = Math.max(0, (dispW - this.box) / 2);
                    const maxY = Math.max(0, (dispH - this.box) / 2);
                    this.offsetX = Math.max(-maxX, Math.min(maxX, this.offsetX));
                    this.offsetY = Math.max(-maxY, Math.min(maxY, this.offsetY));
                },
                onFileChange(e) {
                    const file = e.target.files && e.target.files[0];
                    if (!file) return;
                    if (!file.type.startsWith('image/')) {
                        this.localError = 'File harus berupa gambar (PNG, JPG, atau WebP).';
                        return;
                    }
                    if (file.size > 5 * 1024 * 1024) {
                        this.localError = 'Ukuran file terlalu besar (maksimal 5MB sebelum crop).';
                        return;
                    }
                    this.localError = '';
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        const img = new Image();
                        img.onload = () => {
                            this.imgW = img.naturalWidth;
                            this.imgH = img.naturalHeight;
                            this.zoom = 1;
                            this.offsetX = 0;
                            this.offsetY = 0;
                            this.src = ev.target.result;
                        };
                        img.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                startDrag(e) {
                    this.dragging = true;
                    this.startX = e.clientX - this.offsetX;
                    this.startY = e.clientY - this.offsetY;
                    e.currentTarget.setPointerCapture(e.pointerId);
                },
                onDrag(e) {
                    if (!this.dragging) return;
                    this.offsetX = e.clientX - this.startX;
                    this.offsetY = e.clientY - this.startY;
                    this.clampOffsets();
                },
                endDrag() {
                    this.dragging = false;
                },
                resetCrop() {
                    this.src = null;
                    this.zoom = 1;
                    this.offsetX = 0;
                    this.offsetY = 0;
                    this.localError = '';
                    if ($refs.logoFileInput) $refs.logoFileInput.value = '';
                },
                async saveCrop() {
                    if (!this.src || this.saving) return;
                    this.saving = true;
                    this.localError = '';
                    try {
                        const img = new Image();
                        await new Promise((resolve, reject) => {
                            img.onload = resolve;
                            img.onerror = reject;
                            img.src = this.src;
                        });
                        const outSize = 512;
                        const canvas = document.createElement('canvas');
                        canvas.width = outSize;
                        canvas.height = outSize;
                        const ctx = canvas.getContext('2d');
                        const dispW = this.imgW * this.scale;
                        const dispH = this.imgH * this.scale;
                        const ratio = outSize / this.box;
                        const drawW = dispW * ratio;
                        const drawH = dispH * ratio;
                        const drawX = (outSize - drawW) / 2 + (this.offsetX * ratio);
                        const drawY = (outSize - drawH) / 2 + (this.offsetY * ratio);
                        ctx.drawImage(img, drawX, drawY, drawW, drawH);
                        const dataUrl = canvas.toDataURL('image/png');
                        await $wire.saveCroppedLogo(dataUrl);
                    } catch (err) {
                        this.localError = 'Gagal memproses gambar. Silakan coba lagi.';
                    } finally {
                        this.saving = false;
                    }
                }
            }"
        >
                    <input
                        x-ref="logoFileInput"
                        type="file"
                        id="logo_modal_upload"
                        accept="image/png,image/jpeg,image/webp"
                        @change="onFileChange($event)"
                        class="sr-only"
                    >

                    <!-- Mode 1: Dropzone Pilih dari Galeri -->
                    <div x-show="!src" class="space-y-4">
                        <label
                            for="logo_modal_upload"
                            class="relative flex flex-col items-center justify-center gap-2 h-48 w-full rounded-lg border-2 border-dashed border-slate-200 hover:border-primary-400 hover:bg-slate-50/70 transition-colors cursor-pointer overflow-hidden"
                        >
                            @if ($current_logo_path)
                                <img src="{{ asset('storage/' . $current_logo_path) }}" alt="Logo Toko" class="w-24 h-24 object-contain bg-white">
                                <span class="text-xs font-medium text-slate-600">Pilih dari Galeri untuk Mengganti</span>
                            @else
                                <i data-lucide="image" class="w-10 h-10 text-slate-400"></i>
                                <span class="text-sm font-medium text-slate-700">Pilih dari Galeri</span>
                            @endif
                        </label>

                        @if ($current_logo_path)
                            <button
                                type="button"
                                wire:click="removeLogo"
                                wire:loading.attr="disabled"
                                wire:target="removeLogo"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-rose-600 hover:text-rose-700 cursor-pointer disabled:opacity-50"
                            >
                                <span wire:loading wire:target="removeLogo">
                                    <svg class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                                </span>
                                <i data-lucide="x" wire:loading.remove wire:target="removeLogo" class="w-4 h-4"></i>
                                <span>Hapus Logo Toko</span>
                            </button>
                        @endif
                    </div>

                    <!-- Mode 2: Interactive 1:1 Cropper -->
                    <div x-show="src" x-cloak class="space-y-4">
                        <div class="flex flex-col items-center gap-2">
                            <div
                                @pointerdown="startDrag($event)"
                                @pointermove="onDrag($event)"
                                @pointerup="endDrag()"
                                @pointercancel="endDrag()"
                                class="relative w-64 h-64 overflow-hidden border-2 border-primary-500 bg-slate-100 select-none touch-none cursor-grab active:cursor-grabbing"
                            >
                                <img
                                    :src="src"
                                    alt="Crop Preview"
                                    draggable="false"
                                    class="max-w-none pointer-events-none select-none absolute left-1/2 top-1/2"
                                    :style="'width:' + (imgW * scale) + 'px;height:' + (imgH * scale) + 'px;transform:translate(calc(-50% + ' + offsetX + 'px), calc(-50% + ' + offsetY + 'px));'"
                                >
                                <!-- Grid 1:1 Guide -->
                                <div class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3">
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-r border-b border-white/40"></div>
                                    <div class="border-b border-white/40"></div>
                                    <div class="border-r border-white/40"></div>
                                    <div class="border-r border-white/40"></div>
                                    <div></div>
                                </div>
                            </div>
                            <span class="text-2xs text-slate-400">Geser gambar & atur zoom untuk memposisikan crop 1:1</span>
                        </div>

                        <!-- Zoom Slider -->
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-medium text-slate-500 shrink-0">Zoom</span>
                            <input
                                type="range"
                                min="1"
                                max="3"
                                step="0.05"
                                x-model.number="zoom"
                                @input="clampOffsets()"
                                class="flex-1 accent-primary-600 cursor-pointer"
                            >
                            <span class="text-xs font-semibold text-slate-700 w-10 text-right tabular-nums" x-text="zoom.toFixed(1) + 'x'"></span>
                        </div>

                        <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                            <x-button type="button" variant="outline" size="sm" @click="resetCrop()">
                                Ganti Gambar
                            </x-button>
                            <button
                                type="button"
                                @click="saveCrop()"
                                :disabled="saving"
                                class="h-10 px-4 text-sm font-semibold text-white bg-primary-600 hover:bg-primary-700 rounded-lg shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50"
                            >
                                <svg x-show="saving" x-cloak class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                                <span x-text="saving ? 'Menyimpan...' : 'Simpan Logo (1:1)'">Simpan Logo (1:1)</span>
                            </button>
                        </div>
                    </div>

                    <p x-show="localError" x-cloak class="text-xs text-rose-600 font-medium" x-text="localError"></p>
                    @error('logo')
                        <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
                    @enderror
        </x-modal>
    @endif
</div>
