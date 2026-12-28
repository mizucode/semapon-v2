<div class="space-y-6" x-data="{ section: $wire.entangle('activeSection') }">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Toko</h1>
    </div>

    <!-- Top Tab Navigation -->
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex items-center gap-1 sm:gap-2 overflow-x-auto no-scrollbar" aria-label="Pengaturan Toko">
            @foreach ([
                ['id' => 'profile', 'label' => 'Profil Toko', 'icon' => 'store'],
                ['id' => 'warranty', 'label' => 'Garansi', 'icon' => 'shield-check'],
                ['id' => 'receipt', 'label' => 'Cetak Nota', 'icon' => 'printer'],
                ['id' => 'whatsapp', 'label' => 'Template WA', 'icon' => 'message-circle'],
                ['id' => 'tenant', 'label' => 'Info Tenant', 'icon' => 'building-2'],
            ] as $item)
                <button
                    type="button"
                    @click="section = '{{ $item['id'] }}'"
                    class="inline-flex items-center gap-2 px-3.5 py-2.5 border-b-2 text-xs sm:text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer"
                    :class="section === '{{ $item['id'] }}'
                        ? 'border-primary-600 text-primary-600'
                        : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300'"
                >
                    <i data-lucide="{{ $item['icon'] }}" class="w-4 h-4 shrink-0"></i>
                    <span>{{ $item['label'] }}</span>
                </button>
            @endforeach
        </nav>
    </div>

    <!-- Section Content -->
    <form wire:submit="updateStore" novalidate class="space-y-6">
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
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="default_warranty_days" class="block text-xs font-semibold text-slate-700">Masa Garansi Bawaan (Hari)</label>
                                <span class="text-2xs text-slate-400">Pilih cepat durasi:</span>
                            </div>

                            <!-- Preset duration buttons -->
                            <div x-data="{ warrantyDays: $wire.entangle('default_warranty_days') }" class="flex flex-wrap gap-1.5 mb-2.5">
                                @foreach([0 => '0 Hari (Tanpa Garansi)', 7 => '7 Hari (1 Minggu)', 14 => '14 Hari (2 Minggu)', 30 => '30 Hari (1 Bulan)', 60 => '60 Hari (2 Bulan)', 90 => '90 Hari (3 Bulan)'] as $days => $label)
                                    <button
                                        type="button"
                                        @click="warrantyDays = {{ $days }}"
                                        class="px-2.5 py-1 text-2xs font-medium rounded-lg border transition cursor-pointer"
                                        :class="Number(warrantyDays) === {{ $days }} ? 'bg-primary-50 border-primary-300 text-primary-700 font-bold' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
                                    >
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="relative">
                                <input
                                    wire:model="default_warranty_days"
                                    type="number"
                                    id="default_warranty_days"
                                    min="0"
                                    max="365"
                                    placeholder="30"
                                    class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 font-bold focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                                >
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400">Hari</span>
                            </div>
                            @error('default_warranty_days')
                                <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-2xs text-slate-400">Masa garansi bawaan yang otomatis diterapkan saat membuat nota order baru atau memilih layanan.</p>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="warranty_terms" class="block text-xs font-semibold text-slate-700">Syarat & Ketentuan Garansi Toko (S&K)</label>
                                <button
                                    type="button"
                                    wire:click="loadDefaultWarrantyTerms"
                                    class="text-2xs font-semibold text-primary-600 hover:text-primary-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                    title="Muat template standar ketentuan garansi"
                                >
                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                    <span>Gunakan Template Standar</span>
                                </button>
                            </div>
                            <textarea
                                wire:model="warranty_terms"
                                id="warranty_terms"
                                rows="5"
                                placeholder="Tuliskan syarat klaim garansi toko Anda..."
                                class="block w-full rounded-xl border border-slate-200 p-4 text-xs sm:text-sm text-slate-800 leading-relaxed focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                            @error('warranty_terms')
                                <p class="mt-1 text-2xs text-rose-600 font-medium">{{ $message }}</p>
                            @enderror
                            <p class="mt-1.5 text-2xs text-slate-400">Ketentuan ini akan otomatis dicetak pada nota servis pelanggan dan halaman pelacakan status perbaikan online.</p>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Cetak Nota -->
            <div x-show="section === 'receipt'" x-cloak>
                <x-card title="Kustomisasi Cetak Nota & Struk" subtitle="Informasi yang tertera pada nota cetak tanda terima dan struk kasir">
                    <div class="space-y-4">
                        <div>
                            <label for="receipt_header" class="block text-xs font-semibold text-slate-700 mb-1.5">Judul / Header Nota</label>
                            <input
                                wire:model="receipt_header"
                                type="text"
                                id="receipt_header"
                                placeholder="Contoh: Maju Cell - Servis Bergaransi"
                                class="block w-full rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            >
                        </div>

                        <div>
                            <label for="receipt_footer" class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Kaki / Footer Nota</label>
                            <textarea
                                wire:model="receipt_footer"
                                id="receipt_footer"
                                rows="2"
                                placeholder="Barang yang diservis wajib diambil maksimal 30 hari..."
                                class="block w-full rounded-xl border border-slate-200 p-4 text-sm text-slate-800 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-colors"
                            ></textarea>
                        </div>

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

                        <div>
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
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Section: Template WA -->
            <div x-show="section === 'whatsapp'" x-cloak>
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
                            <div class="space-y-4">
                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label for="whatsapp_template" class="block text-xs font-semibold text-slate-700">Isi Template Pesan</label>
                                        <button
                                            type="button"
                                            wire:click="loadDefaultWhatsappTemplate"
                                            class="text-2xs font-semibold text-primary-600 hover:text-primary-700 hover:underline inline-flex items-center gap-1 cursor-pointer"
                                        >
                                            <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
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
                            </div>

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
            </div>

            <!-- Section: Info Tenant -->
            <div x-show="section === 'tenant'" x-cloak>
                <x-card title="Identitas Tenant" subtitle="Informasi teknis dan status paket toko Anda">
                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Slug Toko:</span>
                            <span class="font-medium text-slate-800 bg-slate-100 px-2 py-0.5 rounded-md text-3xs">{{ $store->slug ?? '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Paket Langganan:</span>
                            <x-badge variant="info">{{ ucfirst($store->plan ?? 'Starter') }}</x-badge>
                        </div>
                        <div class="flex items-center justify-between py-1 border-b border-slate-100">
                            <span class="text-slate-500">Status Toko:</span>
                            <x-badge variant="success">{{ ucfirst($store->status ?? 'Aktif') }}</x-badge>
                        </div>
                        <div class="flex items-center justify-between py-1">
                            <span class="text-slate-500">Store ULID:</span>
                            <span class="text-3xs text-slate-600 font-mono">{{ $store->id ?? '-' }}</span>
                        </div>
                    </div>
                </x-card>
            </div>

            <!-- Save Button (only for editable sections) -->
            <div x-show="section !== 'tenant'" class="flex justify-end">
                <x-button
                    type="submit"
                    variant="primary"
                    size="md"
                    loading="updateStore"
                    icon="save"
                >
                    Simpan Pengaturan
                </x-button>
            </div>
        </form>

    <!-- Modal Ubah Logo Toko (Crop 1:1) -->
    @if ($showLogoModal)
        <div
            wire:key="modal-store-logo"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
            wire:click.self="$set('showLogoModal', false)"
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
            @keydown.escape.window="$wire.set('showLogoModal', false)"
        >
            <div class="w-full max-w-md bg-white rounded-lg shadow-xl border border-slate-200 overflow-hidden">
                <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Ubah Logo Toko</h2>
                        <p class="text-2xs text-slate-500 mt-0.5">Rasio wajib 1:1 (persegi)</p>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showLogoModal', false)"
                        class="p-1 text-slate-500 hover:text-slate-900 rounded-lg hover:bg-slate-100 transition-colors cursor-pointer"
                        aria-label="Tutup"
                    >
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4">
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
                </div>
            </div>
        </div>
    @endif
</div>
