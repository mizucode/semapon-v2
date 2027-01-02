@php
    $imei = $order->device?->imei ?? $order->device?->serial_number ?? $order->device?->imei_or_serial;
    $kelengkapan = filled($order->accessories_included)
        ? $order->accessories_included
        : (filled($order->accessories_brought) ? $order->accessories_brought : '-');
    $complaintText = $order->complaints ?: ($order->complaint ?: '-');
    $trackingUrl = Route::has('tracking.show')
        ? route('tracking.show', $order->order_number)
        : url('/track/' . $order->order_number);
    $storeDefaultWarranty = (int) ($order->store?->getSetting('default_warranty_days', 30) ?? 30);
    $features = \App\Services\PlanAccess::forStore($store);
    $receiptThemeColor = (string) ($order->store?->getSetting('receipt_theme_color', '#0f172a') ?: '#0f172a');
    if (! $features['receipt_theme_color'] || ! preg_match('/^#[0-9A-Fa-f]{6}$/', $receiptThemeColor)) {
        $receiptThemeColor = '#0f172a';
    }
    $storeHeaderTitle = trim((string) (($features['receipt_header'] ? $store->getSetting('receipt_header') : null) ?: ($store?->name ?? 'SEMAPON SERVICE')));
    $storeFooterNote = trim((string) (($features['receipt_footer'] ? $store->getSetting('receipt_footer') : null) ?: 'Terima kasih atas kepercayaan Anda.'));
    if (! $features['remove_branding']) {
        $storeFooterNote .= ' · Dibuat dengan Semapon';
    }
    $warrantyDays = ($order->status === 'picked_up' && $order->warranty_ends_at)
        ? (int) max(1, round($order->warranty_ends_at->diffInDays($order->picked_up_at ?? now())))
        : $storeDefaultWarranty;

    $docHeading = match ($type) {
        'intake' => 'TANDA TERIMA SERVIS',
        'invoice' => 'INVOICE',
        default => 'NOTA SERVIS',
    };
    $customerDisplayName = $order->customer?->name ?? 'Pelanggan Umum';
    $staffDisplayName = $type === 'intake'
        ? ($order->creator?->name ?? $order->technician?->name ?? auth()->user()?->name ?? 'Petugas Toko')
        : ($order->technician?->name ?? $order->creator?->name ?? auth()->user()?->name ?? 'Petugas Toko');
    $dpAmount = (float) max($order->down_payment ?? 0, $order->paid_amount ?? 0);

    $storeWarrantyTerms = trim((string) ($order->store?->getSetting('warranty_terms') ?? ''));
    $warrantyTermsLines = $storeWarrantyTerms
        ? array_values(array_filter(array_map('trim', explode("\n", $storeWarrantyTerms))))
        : [];
    $storeIntakeTerms = trim((string) ($order->store?->getSetting('intake_terms') ?? ''));
    $intakeTermsLines = $storeIntakeTerms
        ? array_values(array_filter(array_map('trim', explode("\n", $storeIntakeTerms))))
        : [];
    $showCustomerInfo = (bool) ($order->store?->getSetting('print_show_customer_info', true) ?? true);
    $showDeviceInfo = (bool) ($order->store?->getSetting('print_show_device_info', true) ?? true);
    $showPhysicalCondition = (bool) ($order->store?->getSetting('print_show_physical_condition', true) ?? true);
    $showIntakeTerms = (bool) ($order->store?->getSetting('print_show_intake_terms', true) ?? true);

    $conditionLabels = [
        'screen_condition' => 'Kaca Layar',
        'lcd_condition' => 'Tampilan LCD',
        'body_condition' => 'Kondisi Bodi / Backdoor',
        'camera_condition' => 'Kamera Depan/Belakang',
        'buttons_condition' => 'Tombol Fisik',
        'charging_condition' => 'Port Charger',
    ];

    $conditionValueLabels = [
        'screen_condition' => [
            'Normal' => 'Normal Mulus',
            'Gores Pemakaian' => 'Gores Pemakaian',
            'Retak Rambut' => 'Retak Rambut',
            'Pecah Parah' => 'Pecah Parah',
        ],
        'lcd_condition' => [
            'Normal' => 'Normal Jernih',
            'Bergaris' => 'Bergaris',
            'Ada Tompel / Dot' => 'Ada Tompel / Dot',
            'Blank Hitam' => 'Blank Total',
        ],
        'body_condition' => [
            'Mulus' => 'Mulus',
            'Lecet Bezel' => 'Lecet Bezel',
            'Penyok / Bengkok' => 'Penyok / Bengkok',
            'Backdoor Pecah' => 'Backdoor Pecah',
        ],
        'camera_condition' => [
            'Normal' => 'Normal Jernih',
            'Buram / Berdebu' => 'Buram / Berdebu',
            'Kaca Kamera Retak' => 'Kaca Kamera Retak',
            'Mati / Blank' => 'Mati / Blank',
        ],
        'buttons_condition' => [
            'Normal' => 'Normal Empuk',
            'Keras / Mendem' => 'Keras / Mendem',
            'Mati / Copot' => 'Mati / Copot',
        ],
        'charging_condition' => [
            'Normal' => 'Normal Kencang',
            'Longgar' => 'Longgar',
            'Patah / Rusak' => 'Patah / Rusak',
        ],
    ];

    $physicalItems = [];
    if (is_array($order->physical_condition)) {
        $isAssoc = array_keys($order->physical_condition) !== range(0, count($order->physical_condition) - 1);
        foreach ($order->physical_condition as $key => $val) {
            if ($isAssoc) {
                $label = $conditionLabels[$key] ?? (
                    strlen((string) $key) <= 3
                        ? strtoupper((string) $key)
                        : ucwords(str_replace(['_', '-'], ' ', (string) $key))
                );
                $displayVal = blank($val) ? 'Tidak Dicek' : ($conditionValueLabels[$key][$val] ?? $val);
                $physicalItems[] = ['label' => $label, 'value' => $displayVal];
            } elseif (! blank($val)) {
                $physicalItems[] = ['label' => null, 'value' => $val];
            }
        }
    } elseif (! empty($order->physical_condition)) {
        $physicalItems[] = ['label' => null, 'value' => $order->physical_condition];
    }

    $physicalText = collect($physicalItems)
        ->map(fn ($item) => $item['label'] ? "{$item['label']}: {$item['value']}" : $item['value'])
        ->implode(', ');

    $deviceName = trim(
        ($order->device?->brand ?? '') . ' ' .
        ($order->device?->model ?? '') .
        ($order->device?->variant ? ' (' . $order->device->variant . ')' : '')
    ) ?: '-';
@endphp

<div
    x-data="{
        sigStaffRole: @js($type === 'intake' ? 'Petugas Penerima Toko' : 'Hormat Kami, Teknisi / Kasir'),
        sigStaffName: '',
        sigCustomerName: ''
    }"
    class="min-h-screen bg-slate-100 pt-6 pb-12 px-4 print:min-h-0 print:bg-white print:p-0"
>
    <!-- Non-printable Actions Toolbar -->
    <div class="max-w-3xl mx-auto mb-4 sm:mb-6 p-3 sm:p-4 bg-white rounded-lg border border-slate-200 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 sm:gap-3 print:hidden">
        <div class="grid grid-cols-2 sm:contents gap-2">
            <x-button href="{{ route('orders.show', $order->id) }}" variant="outline" icon="arrow-left" class="w-full sm:w-auto px-3! sm:px-5! whitespace-nowrap">
                <span class="sm:hidden">Kembali</span>
                <span class="hidden sm:inline">Kembali ke Order</span>
            </x-button>

            <x-button type="button" variant="primary" icon="printer" onclick="window.print()" class="w-full sm:w-auto sm:order-last px-3! sm:px-5! whitespace-nowrap">
                <span class="sm:hidden">{{ $type === 'invoice' ? 'Simpan PDF' : 'Cetak' }}</span>
                <span class="hidden sm:inline">{{ match ($type) { 'intake' => 'Cetak Tanda Terima', 'invoice' => 'Simpan PDF / Cetak', default => 'Cetak Nota Servis' } }}</span>
            </x-button>
        </div>

        <div class="grid grid-cols-3 sm:inline-flex items-center gap-1 rounded-lg bg-slate-100 p-1 border border-slate-200 w-full sm:w-auto">
            <x-button
                type="button"
                size="sm"
                :variant="$format === 'thermal' ? 'outline' : 'ghost'"
                wire:click="$set('format', 'thermal')"
                class="w-full sm:w-auto {{ $format === 'thermal' ? 'border-transparent shadow-xs text-slate-900' : 'text-slate-600' }}"
            >
                Thermal
            </x-button>
            <x-button
                type="button"
                size="sm"
                :variant="$format === 'a5' ? 'outline' : 'ghost'"
                wire:click="$set('format', 'a5')"
                class="w-full sm:w-auto {{ $format === 'a5' ? 'border-transparent shadow-xs text-slate-900' : 'text-slate-600' }}"
            >
                Kertas A5
            </x-button>
            <x-button
                type="button"
                size="sm"
                :variant="($format === 'a4' || $format === 'standard') ? 'outline' : 'ghost'"
                wire:click="$set('format', 'a4')"
                class="w-full sm:w-auto {{ ($format === 'a4' || $format === 'standard') ? 'border-transparent shadow-xs text-slate-900' : 'text-slate-600' }}"
            >
                Kertas A4
            </x-button>
        </div>
    </div>

    @if ($format !== 'thermal' && $type !== 'invoice')
        <!-- Form Edit Tanda Tangan (Hanya di layar) -->
        <x-card
            title="Pengaturan Tanda Tangan"
            subtitle="Kosongkan nama untuk menampilkan garis tanda tangan kosong"
            rounded="rounded-lg"
            class="max-w-3xl mx-auto mb-4 sm:mb-5 print:hidden"
        >
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="sig_staff_role" class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">
                        Keterangan Petugas
                    </label>
                    <input
                        id="sig_staff_role"
                        type="text"
                        x-model="sigStaffRole"
                        placeholder="Teknisi / Kasir"
                        class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                    >
                </div>
                <div>
                    <label for="sig_staff_name" class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">
                        Nama Petugas / Kasir
                    </label>
                    <input
                        id="sig_staff_name"
                        type="text"
                        x-model="sigStaffName"
                        placeholder="Contoh: Budi Santoso"
                        class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                    >
                </div>
                <div>
                    <label for="sig_customer_name" class="block text-sm font-semibold text-slate-800 mb-1.5 sm:mb-2">
                        Nama Pelanggan
                    </label>
                    <input
                        id="sig_customer_name"
                        type="text"
                        x-model="sigCustomerName"
                        placeholder="Contoh: {{ $customerDisplayName }}"
                        class="block w-full rounded-lg border border-slate-200 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-hidden transition-all"
                    >
                </div>
            </div>
        </x-card>
    @endif

    <!-- PRINT STYLES -->
    <style>
        .print-standard-doc {
            --doc-theme: {{ $receiptThemeColor }};
        }

        .print-standard-doc .doc-accent,
        .print-standard-doc .sec-title {
            color: var(--doc-theme);
        }

        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                @if ($format === 'thermal')
                    size: auto;
                    margin: 0 !important;
                @elseif ($format === 'a5')
                    size: A5 portrait;
                    margin: 8mm 7mm;
                @else
                    size: A4 portrait;
                    margin: 12mm 12mm;
                @endif
            }

            .print-preview-stage {
                width: 100% !important;
                max-width: 100% !important;
                height: auto !important;
            }

            .print-standard-doc {
                width: 100% !important;
                max-width: 100% !important;
                transform: none !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
                border-radius: 0 !important;
            }

            .print-standard-doc .sec-keep,
            .print-standard-doc .sig-container {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .print-standard-doc .doc-accent,
            .print-standard-doc .sec-title {
                color: var(--doc-theme) !important;
            }

            .print-standard-doc .badge-lunas {
                color: #047857 !important;
                border-color: #059669 !important;
                background-color: #ecfdf5 !important;
            }

            @if ($format === 'a4')
                .print-standard-doc {
                    font-size: 12.5px !important;
                    line-height: 1.5 !important;
                }

                .print-standard-doc .sec-py {
                    padding-top: 12px !important;
                    padding-bottom: 12px !important;
                }

                .print-standard-doc .sig-space {
                    height: 56px !important;
                }

                .print-standard-doc .tbl-td {
                    padding-top: 7px !important;
                    padding-bottom: 7px !important;
                    font-size: 12.5px !important;
                }
            @else
                .print-standard-doc {
                    font-size: 10px !important;
                    line-height: 1.35 !important;
                }

                .print-standard-doc .sec-py {
                    padding-top: 6px !important;
                    padding-bottom: 6px !important;
                }

                .print-standard-doc .sig-space {
                    height: 38px !important;
                }

                .print-standard-doc h1 {
                    font-size: 14px !important;
                }

                .print-standard-doc h2 {
                    font-size: 12px !important;
                }

                .print-standard-doc .tbl-td {
                    padding-top: 4px !important;
                    padding-bottom: 4px !important;
                    font-size: 10px !important;
                }
            @endif
        }
    </style>

    @if ($format === 'thermal')
        <!-- ========================================================= -->
        <!-- THERMAL RECEIPT FORMAT (58mm - 80mm)                      -->
        <!-- ========================================================= -->
        @php
            $thermalWidthClass = ((int) ($store?->getSetting('thermal_paper_width', 58) ?? 58)) === 80
                ? 'max-w-[80mm]'
                : 'max-w-[58mm] sm:max-w-[72mm]';
        @endphp
        <div class="w-full {{ $thermalWidthClass }} mx-auto bg-white p-4 text-black text-[11px] leading-snug border border-slate-300 shadow-md tabular-nums print:shadow-none print:border-none print:p-2">
            <!-- Header Toko -->
            <div class="text-center pb-2.5 border-b border-dashed border-black">
                @if ($features['receipt_logo'] && $store?->logo_path)
                    <img
                        src="{{ asset('storage/' . $store->logo_path) }}"
                        alt="{{ $store->name ?? 'Logo Toko' }}"
                        class="w-12 h-12 object-contain mx-auto mb-1.5"
                    >
                @endif
                <h1 class="text-sm font-bold uppercase tracking-wide" style="color: {{ $receiptThemeColor }};">
                    {{ $storeHeaderTitle }}
                </h1>
                @if ($store?->address)
                    <p class="text-[10px] leading-tight mt-1">{{ $store->address }}</p>
                @endif
                @if ($store?->phone)
                    <p class="text-[10px] mt-0.5">Telp/WA: {{ $store->display_phone }}</p>
                @endif

                <div class="mt-2 pt-1.5 border-t border-dashed border-black">
                    <p class="text-xs font-bold uppercase tracking-wider">{{ $docHeading }}</p>
                </div>
            </div>

            <!-- Metadata Order -->
            <div class="py-2.5 border-b border-dashed border-black text-[10.5px]">
                <table class="w-full border-collapse">
                    <tbody>
                        <tr>
                            <td class="py-0.5 pr-1.5 align-top whitespace-nowrap w-[62px]">No. Nota</td>
                            <td class="py-0.5 pr-1.5 align-top w-2">:</td>
                            <td class="py-0.5 align-top break-all">{{ $order->order_number }}</td>
                        </tr>
                        <tr>
                            <td class="py-0.5 pr-1.5 align-top whitespace-nowrap">Tanggal</td>
                            <td class="py-0.5 pr-1.5 align-top">:</td>
                            <td class="py-0.5 align-top">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @if ($showCustomerInfo)
                            <tr>
                                <td class="py-0.5 pr-1.5 align-top whitespace-nowrap">Pelanggan</td>
                                <td class="py-0.5 pr-1.5 align-top">:</td>
                                <td class="py-0.5 align-top break-words">{{ $customerDisplayName }}</td>
                            </tr>
                            @if ($order->customer?->phone)
                                <tr>
                                    <td class="py-0.5 pr-1.5 align-top whitespace-nowrap">No. HP</td>
                                    <td class="py-0.5 pr-1.5 align-top">:</td>
                                    <td class="py-0.5 align-top">{{ $order->customer->display_phone }}</td>
                                </tr>
                            @endif
                        @endif
                    </tbody>
                </table>
            </div>

            <!-- Informasi Perangkat -->
            @if ($showDeviceInfo || $type === 'intake')
                <div class="py-2.5 border-b border-dashed border-black space-y-1.5 text-[10.5px] leading-snug">
                    @if ($showDeviceInfo)
                        <div>Perangkat: {{ $deviceName }}</div>

                        @if ($imei)
                            <div>IMEI / SN: <span class="font-mono break-all">{{ $imei }}</span></div>
                        @endif

                        @if ($type === 'intake')
                            <div>Kelengkapan: {{ $kelengkapan }}</div>
                        @endif
                    @endif

                    @if ($type === 'intake')
                        @if ($showPhysicalCondition && count($physicalItems) > 0)
                            <div class="pt-1">
                                <div>Checklist Kondisi Fisik Awal:</div>
                                <div class="space-y-1 mt-0.5">
                                    @foreach ($physicalItems as $item)
                                        <div>
                                            @if ($item['label'])
                                                <div>{{ $item['label'] }}:</div>
                                                <div>{{ $item['value'] }}</div>
                                            @else
                                                <div>{{ $item['value'] }}</div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="pt-1">Keluhan Utama Kerusakan: {{ $complaintText }}</div>
                    @endif
                </div>
            @endif

            @if ($type === 'intake')
                <!-- Ketentuan & QR Tracking (Thermal Intake) -->
                <div class="pt-2.5 space-y-2.5 text-[9.5px] leading-tight">
                    @if ($showIntakeTerms)
                        @if (! empty($intakeTermsLines))
                            <div class="space-y-0.5 text-left text-[9px] leading-tight">
                                @foreach ($intakeTermsLines as $termLine)
                                    @if (preg_match('/^(\d+[\.\)]|-|•)\s+(.+)$/u', $termLine, $termMatch))
                                        <div class="flex items-start gap-1">
                                            <span class="shrink-0 w-3">{{ $termMatch[1] }}</span>
                                            <span class="min-w-0 flex-1">{{ $termMatch[2] }}</span>
                                        </div>
                                    @else
                                        <p>{{ $termLine }}</p>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <ol class="list-decimal pl-3.5 space-y-0.5 text-left">
                                <li>Tanda terima ini adalah bukti sah penyerahan & kepemilikan saat pengambilan unit.</li>
                                <li>Pengambilan unit wajib menunjukkan lembar tanda terima ini atau verifikasi pemilik.</li>
                                <li>Estimasi biaya dan tindakan perbaikan akan dikonfirmasi sebelum pengerjaan dilakukan.</li>
                            </ol>
                        @endif
                    @endif

                    <div class="p-2 border border-dashed border-black text-center">
                        <p class="font-bold text-[9.5px] uppercase">Lacak Servis Online</p>
                        <div class="mt-1.5 inline-flex items-center justify-center bg-white p-1">
                            {!! $trackingQrSvg !!}
                        </div>
                    </div>

                    <p class="text-center font-semibold pt-1">{{ $storeFooterNote }}</p>
                </div>
            @else
                <!-- Rincian Jasa & Sparepart (Nota Thermal) -->
            <div class="py-2.5 border-b border-dashed border-black space-y-1.5 text-[10.5px]">
                <span class="font-bold uppercase block text-[9.5px]">Rincian Servis & Sparepart:</span>
                @forelse ($order->items as $item)
                    <div class="flex justify-between items-start gap-2">
                        <span class="leading-tight">{{ $item->name }}</span>
                        <span class="font-bold shrink-0">Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <div class="italic text-[10px]">Belum ada rincian jasa</div>
                @endforelse
            </div>

            <!-- Total Biaya (Nota Thermal) -->
            <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[10.5px]">
                @if ($order->is_cost_undetermined)
                    <div class="flex justify-between font-bold">
                        <span>TOTAL BIAYA</span>
                        <span>Menunggu Diagnosa</span>
                    </div>
                    @if ($order->paid_amount > 0)
                        <div class="flex justify-between">
                            <span>Titipan DP</span>
                            <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between pt-1 border-t border-dashed border-black font-bold">
                        <span>SISA TAGIHAN</span>
                        <span>Menyusul</span>
                    </div>
                @else
                    <div class="flex justify-between font-bold">
                        <span>TOTAL</span>
                        <span>Rp {{ number_format($order->total_cost, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Terbayar</span>
                        <span>Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between font-bold text-xs pt-1 border-t border-dashed border-black">
                        <span>SISA TAGIHAN</span>
                        <span>{{ $order->total_cost > 0 && $order->remaining_balance <= 0 ? 'LUNAS' : 'Rp ' . number_format($order->remaining_balance, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>

            <!-- Footer & Garansi (Nota Thermal) -->
            <div class="pt-2.5 space-y-2.5 text-[9.5px] leading-tight">
                @if ($warrantyDays > 0)
                    <p class="text-center font-bold border border-black py-1 uppercase">
                        GARANSI TOKO: {{ $warrantyDays }} HARI
                    </p>
                @endif

                @if (! empty($warrantyTermsLines))
                    <div class="space-y-0.5 text-left text-[9px] leading-tight">
                        @foreach ($warrantyTermsLines as $termLine)
                            @if (preg_match('/^(\d+[\.\)]|-|•)\s+(.+)$/u', $termLine, $termMatch))
                                <div class="flex items-start gap-1">
                                    <span class="shrink-0 w-3">{{ $termMatch[1] }}</span>
                                    <span class="min-w-0 flex-1">{{ $termMatch[2] }}</span>
                                </div>
                            @else
                                <p>{{ $termLine }}</p>
                            @endif
                        @endforeach
                    </div>
                @else
                    <ol class="list-decimal pl-3.5 space-y-0.5 text-left">
                        <li>Nota asli wajib dibawa saat pengambilan unit.</li>
                        <li>Barang tidak diambil lebih dari 30 hari di luar tanggung jawab kami.</li>
                        <li>Garansi gugur jika segel rusak / terkena cairan / human error.</li>
                    </ol>
                @endif

                <div class="p-2 border border-dashed border-black text-center">
                    <p class="font-bold text-[9.5px] uppercase">Lacak Servis Online</p>
                    <div class="mt-1.5 inline-flex items-center justify-center bg-white p-1">
                        {!! $trackingQrSvg !!}
                    </div>
                </div>

                <p class="text-center font-semibold pt-1">{{ $storeFooterNote }}</p>
            </div>
            @endif
        </div>
    @else
        <!-- ========================================================= -->
        <!-- STANDARD COMMERCIAL DOCUMENT FORMAT (A4 / A5)             -->
        <!-- ========================================================= -->
        @php
            $isA5 = $format === 'a5';
            $a5SecHeading = $isA5 ? 'text-[9.5px]' : 'text-[11px]';
            $a5Body = $isA5 ? 'text-[10px]' : 'text-xs';
            $a5Muted = $isA5 ? 'text-[9px]' : 'text-[10.5px]';
            $a5TblHead = $isA5 ? 'text-[8.5px]' : 'text-[10px]';
            $a5TblCell = $isA5 ? 'py-1.5 px-2.5 text-[10px]' : 'py-2 px-3';
            $a5SecPad = $isA5 ? 'py-2.5' : 'py-3.5';
            $sheetWidthPx = $isA5 ? 576 : 768;
        @endphp
        <div
            wire:key="preview-stage-{{ $format }}"
            x-data="{
                scale: 1,
                stageHeight: null,
                sheetWidth: {{ $sheetWidthPx }},
                updateScale() {
                    const stage = this.$refs.stage;
                    const sheet = this.$refs.sheet;
                    if (!stage || !sheet) return;
                    const available = stage.clientWidth;
                    this.scale = available < this.sheetWidth ? Math.max(0.3, available / this.sheetWidth) : 1;
                    this.stageHeight = Math.ceil(sheet.offsetHeight * this.scale);
                },
                init() {
                    this.$nextTick(() => this.updateScale());
                    if (typeof ResizeObserver !== 'undefined') {
                        const ro = new ResizeObserver(() => this.updateScale());
                        ro.observe(this.$refs.stage);
                        ro.observe(this.$refs.sheet);
                    }
                }
            }"
            x-ref="stage"
            class="print-preview-stage {{ $isA5 ? 'max-w-[576px]' : 'max-w-[768px]' }} mx-auto overflow-hidden print:overflow-visible"
            :style="stageHeight ? `height: ${stageHeight}px` : ''"
        >
        <div
            x-ref="sheet"
            class="print-standard-doc {{ $isA5 ? 'w-[576px] p-6' : 'w-[768px] p-10' }} bg-white rounded-lg border border-slate-200 shadow-md text-slate-900 leading-snug tabular-nums origin-top-left"
            :style="`transform: scale(${scale});`"
        >
            <!-- 1. KOP SURAT 2 KOLOM BERSIH (Kiri: Toko, Judul, Info | Kanan: Nomor & Tanggal) -->
            <div class="{{ $format === 'a5' ? 'pb-3 gap-3' : 'pb-4 gap-6' }} sec-py border-b border-slate-200 flex flex-row items-center justify-between">
                <!-- Kiri: Logo + Nama Toko, Judul Dokumen & Info Kontak -->
                <div class="flex items-center {{ $format === 'a5' ? 'gap-3' : 'gap-4' }} min-w-0 flex-1">
                    @if ($features['receipt_logo'] && $store?->logo_path)
                        <img
                            src="{{ asset('storage/' . $store->logo_path) }}"
                            alt="{{ $store->name }}"
                            class="{{ $format === 'a5' ? 'w-11 h-11' : 'w-16 h-16' }} object-contain shrink-0"
                        >
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="{{ $format === 'a5' ? 'text-[9.5px]' : 'text-[11px]' }} font-bold uppercase tracking-wider text-slate-500 leading-tight">
                            {{ $docHeading }}
                        </p>
                        <h1 class="doc-accent {{ $format === 'a5' ? 'text-lg' : 'text-2xl' }} font-extrabold uppercase tracking-tight leading-tight mt-0.5">
                            {{ $storeHeaderTitle }}
                        </h1>
                        @if ($store?->address)
                            <p class="{{ $format === 'a5' ? 'text-[9.5px]' : 'text-[11px]' }} text-slate-600 mt-1 leading-snug">
                                {{ $store->address }}
                            </p>
                        @endif
                        @if ($store?->phone || $store?->email)
                            <p class="{{ $format === 'a5' ? 'text-[9.5px]' : 'text-[11px]' }} text-slate-600 mt-0.5 leading-snug">
                                @if ($store?->phone)
                                    <span class="whitespace-nowrap">Telp/WA: {{ $store->display_phone }}</span>
                                @endif
                                @if ($store?->phone && $store?->email)
                                    <span class="{{ $format === 'a5' ? 'mx-1' : 'mx-1.5' }} text-slate-300">|</span>
                                @endif
                                @if ($store?->email)
                                    <span class="whitespace-nowrap">{{ $store->email }}</span>
                                @endif
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Kanan: Nomor Order & Tanggal -->
                <div class="text-right shrink-0 flex flex-col items-end">
                    <p class="doc-accent {{ $format === 'a5' ? 'text-sm' : 'text-base' }} font-extrabold tracking-tight leading-tight">
                        #{{ $order->order_number }}
                    </p>
                    <p class="{{ $format === 'a5' ? 'text-[9.5px]' : 'text-[11px]' }} text-slate-600 mt-0.5">
                        Tgl: {{ $order->created_at->isoFormat('D MMMM Y') }}
                    </p>
                </div>
            </div>

            <!-- Banner Ringkas Lacak Status + QR Code Sejajar -->
            <div class="{{ $isA5 ? 'py-2 px-3 my-2.5 gap-3' : 'py-2.5 px-3.5 my-3.5 gap-4' }} print:my-2.5 bg-slate-50 border border-slate-200/90 rounded-lg flex items-center justify-between">
                <div class="min-w-0">
                    <span class="block font-bold text-slate-900 uppercase tracking-wider {{ $isA5 ? 'text-[9px]' : 'text-[10px]' }}">
                        Lacak Status Servis Online
                    </span>
                    <p class="{{ $isA5 ? 'text-[9.5px]' : 'text-[11px]' }} font-medium text-slate-900 break-all mt-0.5">{{ $trackingUrl }}</p>
                    <p class="{{ $isA5 ? 'text-[8.5px]' : 'text-[10px]' }} text-slate-500 mt-0.5">Scan QR di samping untuk memantau progres perbaikan & masa garansi secara real-time.</p>
                </div>
                <div class="bg-white {{ $isA5 ? 'p-1' : 'p-1.5' }} rounded-lg border border-slate-200 inline-flex items-center justify-center shrink-0">
                    {!! $trackingQrSvg !!}
                </div>
            </div>

            @if ($showCustomerInfo || $showDeviceInfo)
                <!-- 2. GRID INFORMASI PELANGGAN & PERANGKAT (Ringkas & Padat) -->
                <div class="grid {{ ($showCustomerInfo && $showDeviceInfo) ? 'grid-cols-2' : 'grid-cols-1' }} {{ $isA5 ? 'gap-4' : 'gap-5' }} print:gap-4 {{ $a5SecPad }} sec-py border-b border-slate-200 {{ $a5Body }}">
                    @if ($showCustomerInfo)
                        <!-- Kolom Kiri: Data Pelanggan -->
                        <div>
                            <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider {{ $isA5 ? 'mb-1.5' : 'mb-2' }}">
                                Data Pelanggan
                            </h3>
                            <dl class="space-y-1 {{ $isA5 ? 'text-[10px]' : 'text-[11.5px]' }}">
                                <div class="grid {{ $isA5 ? 'grid-cols-[70px_1fr]' : 'grid-cols-[84px_1fr]' }} gap-2">
                                    <dt class="text-slate-500">Pelanggan</dt>
                                    <dd class="font-semibold text-slate-900">{{ $customerDisplayName }}</dd>
                                </div>
                                <div class="grid {{ $isA5 ? 'grid-cols-[70px_1fr]' : 'grid-cols-[84px_1fr]' }} gap-2">
                                    <dt class="text-slate-500">No. Telepon</dt>
                                    <dd class="font-medium text-slate-900">{{ $order->customer?->display_phone ?: '-' }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif

                    @if ($showDeviceInfo)
                        <!-- Kolom Kanan: Identitas Perangkat -->
                        <div class="{{ $showCustomerInfo ? 'border-l border-slate-200 ' . ($isA5 ? 'pl-4' : 'pl-5') . ' print:pl-4' : '' }}">
                            <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider {{ $isA5 ? 'mb-1.5' : 'mb-2' }}">
                                Identitas Perangkat Smartphone
                            </h3>
                            <dl class="space-y-1 {{ $isA5 ? 'text-[10px]' : 'text-[11.5px]' }}">
                                <div class="grid {{ $isA5 ? 'grid-cols-[70px_1fr]' : 'grid-cols-[84px_1fr]' }} gap-2">
                                    <dt class="text-slate-500">Perangkat</dt>
                                    <dd class="font-semibold text-slate-900 leading-snug">{{ $deviceName }}</dd>
                                </div>
                                <div class="grid {{ $isA5 ? 'grid-cols-[70px_1fr]' : 'grid-cols-[84px_1fr]' }} gap-2">
                                    <dt class="text-slate-500">IMEI / SN</dt>
                                    <dd class="font-mono text-slate-900 break-all">{{ $imei ?: '-' }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif
                </div>
            @endif

            @if ($type === 'intake')
                <!-- 3. KELUHAN, KELENGKAPAN & KONDISI FISIK AWAL (Khusus Tanda Terima Serah Terima Unit) -->
                <div class="{{ $a5SecPad }} sec-py space-y-4 print:space-y-3 border-b border-slate-200 {{ $a5Body }}">
                    <div>
                        <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider mb-1.5">
                            Keluhan Utama Kerusakan
                        </h3>
                        <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-900 leading-relaxed">
                            {{ $complaintText }}
                        </div>
                    </div>

                    <div>
                        <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider mb-1.5">
                            Kelengkapan yang Dititipkan
                        </h3>
                        <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-900 leading-relaxed">
                            {{ $kelengkapan }}
                        </div>
                    </div>

                    @if ($showPhysicalCondition && count($physicalItems) > 0)
                        <div class="sec-keep">
                            <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider mb-1.5">
                                Checklist Kondisi Fisik Awal
                            </h3>
                            <div class="border border-slate-200 rounded-lg overflow-hidden">
                                <table class="w-full {{ $a5Body }} text-left text-slate-900">
                                    <thead class="bg-slate-50 uppercase {{ $a5TblHead }} font-bold text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="tbl-td {{ $isA5 ? 'py-1 px-2.5' : 'py-1.5 px-3' }} w-1/2">Komponen Pemeriksaan</th>
                                            <th class="tbl-td {{ $isA5 ? 'py-1 px-2.5' : 'py-1.5 px-3' }} w-1/2">Kondisi Tercatat</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($physicalItems as $item)
                                            <tr>
                                                <td class="tbl-td {{ $isA5 ? 'py-1 px-2.5' : 'py-1.5 px-3' }} text-slate-500 w-1/2">{{ $item['label'] ?: 'Kondisi Umum' }}</td>
                                                <td class="tbl-td {{ $isA5 ? 'py-1 px-2.5' : 'py-1.5 px-3' }} font-medium text-slate-900 w-1/2">{{ $item['value'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            @if ($type === 'intake')
                @if ($showIntakeTerms)
                    <!-- 4A. TANDA TERIMA (INTAKE): KETENTUAN PENYERAHAN UNIT -->
                    <div class="{{ $a5SecPad }} sec-py sec-keep border-b border-slate-200 {{ $a5Body }}">
                        <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider mb-1.5">
                            Ketentuan Penyerahan Unit
                        </h3>
                        @if (! empty($intakeTermsLines))
                            <div class="space-y-1 {{ $a5Muted }} text-slate-500 leading-relaxed">
                                @foreach ($intakeTermsLines as $termLine)
                                    @if (preg_match('/^(\d+[\.\)]|-|•)\s+(.+)$/u', $termLine, $termMatch))
                                        <div class="flex items-start gap-1.5">
                                            <span class="shrink-0 w-3.5 font-medium text-slate-500">{{ $termMatch[1] }}</span>
                                            <span class="min-w-0 flex-1">{{ $termMatch[2] }}</span>
                                        </div>
                                    @else
                                        <p>{{ $termLine }}</p>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <ol class="list-decimal pl-4 space-y-1 {{ $a5Muted }} text-slate-500 leading-relaxed">
                                <li>Tanda terima ini adalah bukti sah penyerahan & kepemilikan saat pengambilan unit.</li>
                                <li>Pengambilan unit wajib menunjukkan lembar tanda terima ini atau verifikasi pemilik.</li>
                                <li>Estimasi biaya dan tindakan perbaikan akan dikonfirmasi sebelum pengerjaan dilakukan.</li>
                            </ol>
                        @endif
                    </div>
                @endif
            @else
                <!-- 4B. NOTA SERVIS (RECEIPT): TABEL RINCIAN BIAYA -->
                <div class="{{ $a5SecPad }} sec-py sec-keep border-b border-slate-200">
                    <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider {{ $isA5 ? 'mb-1.5' : 'mb-2' }}">
                        Rincian Perbaikan & Suku Cadang
                    </h3>
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <table class="w-full {{ $a5Body }} text-left text-slate-900">
                            <thead class="bg-slate-50 text-slate-500 uppercase {{ $a5TblHead }} border-b border-slate-200 font-bold">
                                <tr>
                                    <th class="tbl-td {{ $a5TblCell }} w-10 text-center">No</th>
                                    <th class="tbl-td {{ $a5TblCell }}">Deskripsi Layanan / Sparepart</th>
                                    <th class="tbl-td {{ $a5TblCell }} text-right {{ $isA5 ? 'w-28' : 'w-36' }}">Biaya</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($order->items as $index => $item)
                                    <tr>
                                        <td class="tbl-td {{ $a5TblCell }} text-center text-slate-500">{{ $index + 1 }}</td>
                                        <td class="tbl-td {{ $a5TblCell }} font-medium text-slate-900">{{ $item->name }}</td>
                                        <td class="tbl-td {{ $a5TblCell }} text-right font-semibold text-slate-900">
                                            Rp {{ number_format($item->price, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="tbl-td py-3 text-center text-slate-500 italic">
                                            Belum ada rincian item jasa atau sparepart
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 5B. KETENTUAN GARANSI & RINGKASAN PEMBAYARAN -->
                <div class="{{ $a5SecPad }} sec-py sec-keep border-b border-slate-200 grid grid-cols-2 {{ $isA5 ? 'gap-4' : 'gap-5' }} print:gap-4 {{ $a5Body }}">
                    <!-- Kiri: Ketentuan & Masa Garansi -->
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider">
                                Ketentuan Servis & Garansi
                            </h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md {{ $isA5 ? 'text-[8.5px]' : 'text-[10px]' }} font-bold uppercase tracking-wide border border-slate-300 bg-slate-50 text-slate-900">
                                {{ $warrantyDays > 0 ? "Garansi {$warrantyDays} Hari" : 'Tanpa Garansi' }}
                            </span>
                        </div>

                        @if (! empty($warrantyTermsLines))
                            <div class="space-y-1 {{ $a5Muted }} text-slate-500 leading-relaxed">
                                @foreach ($warrantyTermsLines as $termLine)
                                    @if (preg_match('/^(\d+[\.\)]|-|•)\s+(.+)$/u', $termLine, $termMatch))
                                        <div class="flex items-start gap-1.5">
                                            <span class="shrink-0 w-3.5 font-medium text-slate-500">{{ $termMatch[1] }}</span>
                                            <span class="min-w-0 flex-1">{{ $termMatch[2] }}</span>
                                        </div>
                                    @else
                                        <p>{{ $termLine }}</p>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <ol class="list-decimal pl-4 space-y-1 {{ $a5Muted }} text-slate-500 leading-relaxed">
                                <li>Nota ini adalah bukti sah kepemilikan & klaim garansi servis.</li>
                                @if ($warrantyDays > 0)
                                    <li>Garansi berlaku {{ $warrantyDays }} hari sejak tanggal pengambilan untuk kerusakan & komponen yang sama.</li>
                                @endif
                                <li>Garansi gugur apabila segel rusak, terkena cairan, jatuh, atau kesalahan pemakaian.</li>
                            </ol>
                        @endif
                    </div>

                    <!-- Kanan: Ringkasan Tagihan -->
                    <div class="space-y-1.5 bg-slate-50 {{ $isA5 ? 'p-3' : 'p-4' }} print:p-3 rounded-lg border border-slate-200 self-start">
                        <h3 class="sec-title {{ $a5SecHeading }} font-bold uppercase tracking-wider mb-1">
                            Ringkasan Pembayaran
                        </h3>

                        @if ($order->is_cost_undetermined)
                            <div class="p-2.5 rounded-lg bg-white border border-slate-200">
                                <span class="block {{ $isA5 ? 'text-[8.5px]' : 'text-[10px]' }} uppercase tracking-wider font-bold text-slate-500">Status Biaya</span>
                                <p class="{{ $a5Body }} font-semibold mt-0.5 text-slate-900">Menunggu Diagnosa / Konfirmasi Teknisi</p>
                            </div>
                            @if ($order->paid_amount > 0)
                                <div class="flex justify-between text-slate-500 pt-1">
                                    <span>Titipan DP</span>
                                    <span class="font-semibold text-slate-900">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between pt-1.5 border-t border-slate-200">
                                <span class="font-bold text-slate-900">Sisa Tagihan</span>
                                <span class="font-medium text-slate-500 italic">Menyusul setelah konfirmasi</span>
                            </div>
                        @else
                            <div class="flex justify-between text-slate-500">
                                <span>Total Biaya</span>
                                <span class="font-bold text-slate-900 {{ $isA5 ? 'text-xs' : 'text-sm' }}">Rp {{ number_format($order->total_cost, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>Telah Dibayar</span>
                                <span class="font-semibold text-slate-900">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-200">
                                @if ($order->total_cost > 0 && $order->remaining_balance <= 0)
                                    <span class="font-bold text-slate-900">Status Tagihan</span>
                                    <span class="badge-lunas inline-flex items-center {{ $isA5 ? 'px-2 py-0.5 text-[10px]' : 'px-2.5 py-0.5 text-xs' }} rounded-md border border-emerald-600 bg-emerald-50 text-emerald-700 font-extrabold tracking-wider uppercase">
                                        LUNAS
                                    </span>
                                @else
                                    <span class="font-bold text-slate-900">Sisa Tagihan</span>
                                    <span class="font-extrabold {{ $isA5 ? 'text-sm' : 'text-base' }} text-slate-900">
                                        Rp {{ number_format($order->remaining_balance, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- 6. TANDA TANGAN + NAMA TERANG & CATATAN KAKI -->
            <div class="{{ $isA5 ? 'pt-3' : 'pt-4' }} sec-py sig-container">
                @if ($type !== 'invoice')
                    <div class="grid grid-cols-2 gap-12 text-center {{ $a5Body }}">
                        <div>
                            <p class="{{ $isA5 ? 'text-[9.5px]' : 'text-[11px]' }} font-semibold text-slate-500">
                                <span x-text="sigStaffRole.trim() || @js($type === 'intake' ? 'Petugas Penerima Toko' : 'Hormat Kami, Teknisi / Kasir')">{{ $type === 'intake' ? 'Petugas Penerima Toko' : 'Hormat Kami, Teknisi / Kasir' }}</span>
                            </p>
                            <div class="sig-space {{ $isA5 ? 'h-12' : 'h-16' }} border-b border-slate-400 max-w-[200px] mx-auto"></div>
                            <p class="mt-1.5 font-bold text-slate-900 {{ $isA5 ? 'text-[10px]' : 'text-[11.5px]' }}">
                                <span x-text="sigStaffName.trim() || '........................'">........................</span>
                            </p>
                        </div>
                        <div>
                            <p class="{{ $isA5 ? 'text-[9.5px]' : 'text-[11px]' }} font-semibold text-slate-500">Pelanggan</p>
                            <div class="sig-space {{ $isA5 ? 'h-12' : 'h-16' }} border-b border-slate-400 max-w-[200px] mx-auto"></div>
                            <p class="mt-1.5 font-bold text-slate-900 {{ $isA5 ? 'text-[10px]' : 'text-[11.5px]' }}">
                                <span x-text="sigCustomerName.trim() || '........................'">........................</span>
                            </p>
                        </div>
                    </div>
                @else
                    <p class="text-center {{ $a5Muted }} text-slate-400 italic">
                        Tagihan ini dibuat secara elektronik dan sah tanpa tanda tangan.
                    </p>
                @endif

                @if ($storeFooterNote)
                    <p class="{{ $type === 'invoice' ? 'mt-2.5' : 'mt-4' }} pt-2.5 border-t border-dashed border-slate-200 text-center {{ $a5Muted }} text-slate-500">
                        {{ $storeFooterNote }}
                    </p>
                @endif
            </div>
        </div>
        </div>
    @endif

    <!-- Panduan Cetak (Hanya tampil di layar, tidak ikut tercetak) -->
    <div class="print:hidden {{ $format === 'thermal' ? 'max-w-md' : ($format === 'a5' ? 'max-w-xl' : 'max-w-3xl') }} mx-auto mt-5 bg-slate-50 border border-slate-200/90 rounded-lg px-4 py-3 text-xs text-slate-600">
        <div class="flex items-start gap-2.5">
            <i data-lucide="info" class="w-4 h-4 text-primary-600 shrink-0 mt-0.5"></i>
            <div class="space-y-1">
                <p class="font-semibold text-slate-800">Panduan Cetak</p>
                <ul class="list-disc pl-4 space-y-0.5 text-[11.5px] leading-relaxed">
                    @if ($format === 'thermal')
                        <li>Pilih printer thermal dan sesuaikan lebar kertas (<strong>58mm / 80mm</strong>).</li>
                        <li>Set <strong>Margins: None</strong> dan matikan opsi <strong>Headers and footers</strong> di dialog cetak browser.</li>
                    @else
                        @if ($type !== 'invoice')
                            <li>Gunakan form tanda tangan di atas preview jika ingin mengisi keterangan petugas atau nama sebelum mencetak (jika dikosongkan otomatis menjadi <strong>........................</strong>).</li>
                        @endif
                        <li>Pilih ukuran kertas <strong>{{ strtoupper($format) }}</strong>, matikan <strong>Headers and footers</strong>, dan aktifkan <strong>Background graphics</strong> agar warna dan badge tercetak rapi.</li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div>
