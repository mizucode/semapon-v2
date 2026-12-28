@php
    $imei = $order->device?->imei ?? $order->device?->serial_number ?? $order->device?->imei_or_serial;
    $kelengkapan = $order->accessories_included ?? $order->accessories_brought ?? 'Unit saja';
    $complaintText = $order->complaints ?: ($order->complaint ?: '-');
    $trackingUrl = Route::has('tracking.show')
        ? route('tracking.show', $order->order_number)
        : url('/track/' . $order->order_number);
    $storeDefaultWarranty = (int) ($order->store?->getSetting('default_warranty_days', 30) ?? 30);
    $receiptThemeColor = (string) ($order->store?->getSetting('receipt_theme_color', '#0f172a') ?: '#0f172a');
    if (! preg_match('/^#[0-9A-Fa-f]{6}$/', $receiptThemeColor)) {
        $receiptThemeColor = '#0f172a';
    }
    $storeHeaderTitle = trim((string) ($store?->getSetting('receipt_header') ?: ($store?->name ?? 'SEMAPON SERVICE')));
    $storeFooterNote = trim((string) ($store?->getSetting('receipt_footer') ?: 'Terima kasih atas kepercayaan Anda.'));
    $warrantyDays = ($order->status === 'picked_up' && $order->warranty_ends_at)
        ? (int) max(1, round($order->warranty_ends_at->diffInDays($order->picked_up_at ?? now())))
        : $storeDefaultWarranty;

    $docHeading = $type === 'intake' ? 'TANDA TERIMA SERVIS' : 'NOTA SERVIS';
    $customerDisplayName = $order->customer?->name ?? 'Pelanggan Umum';
    $staffDisplayName = $type === 'intake'
        ? ($order->creator?->name ?? $order->technician?->name ?? auth()->user()?->name ?? 'Petugas Toko')
        : ($order->technician?->name ?? $order->creator?->name ?? auth()->user()?->name ?? 'Petugas Toko');
    $dpAmount = (float) max($order->down_payment ?? 0, $order->paid_amount ?? 0);

    $storeWarrantyTerms = trim((string) ($order->store?->getSetting('warranty_terms') ?? ''));
    $warrantyTermsLines = $storeWarrantyTerms
        ? array_values(array_filter(array_map('trim', explode("\n", $storeWarrantyTerms))))
        : [];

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
            if (blank($val)) {
                continue;
            }
            if ($isAssoc) {
                $label = $conditionLabels[$key] ?? (
                    strlen((string) $key) <= 3
                        ? strtoupper((string) $key)
                        : ucwords(str_replace(['_', '-'], ' ', (string) $key))
                );
                $displayVal = $conditionValueLabels[$key][$val] ?? $val;
                $physicalItems[] = ['label' => $label, 'value' => $displayVal];
            } else {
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

<div class="min-h-screen bg-slate-100 py-6 px-4 print:min-h-0 print:bg-white print:p-0">
    <!-- Non-printable Actions Toolbar -->
    <div class="max-w-3xl mx-auto mb-6 p-3 sm:p-4 bg-white rounded-lg border border-slate-200 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 print:hidden">
        <x-button href="{{ route('orders.show', $order->id) }}" variant="outline" icon="arrow-left" class="w-full sm:w-auto">
            Kembali ke Order
        </x-button>

        <div class="inline-flex items-center justify-center rounded-lg bg-slate-100 p-1 border border-slate-200 w-full sm:w-auto h-10">
            <button
                type="button"
                wire:click="$set('format', 'thermal')"
                class="flex-1 sm:flex-none h-8 px-4 inline-flex items-center justify-center text-sm font-semibold rounded-lg transition-all cursor-pointer {{ $format === 'thermal' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Thermal
            </button>
            <button
                type="button"
                wire:click="$set('format', 'a5')"
                class="flex-1 sm:flex-none h-8 px-4 inline-flex items-center justify-center text-sm font-semibold rounded-lg transition-all cursor-pointer {{ $format === 'a5' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Kertas A5
            </button>
            <button
                type="button"
                wire:click="$set('format', 'a4')"
                class="flex-1 sm:flex-none h-8 px-4 inline-flex items-center justify-center text-sm font-semibold rounded-lg transition-all cursor-pointer {{ ($format === 'a4' || $format === 'standard') ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-600 hover:text-slate-900' }}"
            >
                Kertas A4
            </button>
        </div>

        <x-button type="button" variant="primary" icon="printer" onclick="window.print()" class="w-full sm:w-auto">
            Cetak {{ $type === 'intake' ? 'Tanda Terima' : 'Nota Servis' }}
        </x-button>
    </div>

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

            .print-standard-doc {
                width: 100% !important;
                max-width: 100% !important;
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
                <h1 class="text-sm font-bold uppercase tracking-wide" style="color: {{ $receiptThemeColor }};">
                    {{ $storeHeaderTitle }}
                </h1>
                @if ($store?->address)
                    <p class="text-[10px] leading-tight mt-1">{{ $store->address }}</p>
                @endif
                @if ($store?->phone)
                    <p class="text-[10px] mt-0.5">Telp/WA: {{ $store->phone }}</p>
                @endif

                <div class="mt-2 pt-1.5 border-t border-dotted border-black">
                    <p class="text-xs font-bold uppercase tracking-wider">{{ $docHeading }}</p>
                </div>
            </div>

            <!-- Metadata Order -->
            <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[10.5px]">
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">No. Nota</span>
                    <span class="font-bold text-right">{{ $order->order_number }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">Tanggal</span>
                    <span class="text-right">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="shrink-0">Pelanggan</span>
                    <span class="font-bold text-right">{{ $customerDisplayName }}</span>
                </div>
                @if ($order->customer?->phone)
                    <div class="flex justify-between gap-2">
                        <span class="shrink-0">No. HP</span>
                        <span class="text-right">{{ $order->customer->phone }}</span>
                    </div>
                @endif
            </div>

            <!-- Informasi Perangkat -->
            <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[10.5px]">
                <div>
                    <span class="block text-[9.5px] uppercase text-slate-700">Perangkat:</span>
                    <span class="font-bold block leading-snug">{{ $deviceName }}</span>
                </div>

                @if ($imei)
                    <div class="flex justify-between gap-2">
                        <span class="shrink-0">IMEI / SN</span>
                        <span class="font-mono text-right break-all">{{ $imei }}</span>
                    </div>
                @endif

                @if ($type === 'intake')
                    <div>
                        <span class="block text-[9.5px] uppercase text-slate-700">Kelengkapan:</span>
                        <span class="block">{{ $kelengkapan }}</span>
                    </div>

                    @if ($physicalText)
                        <div>
                            <span class="block text-[9.5px] uppercase text-slate-700">Kondisi Fisik:</span>
                            <span class="block leading-tight">{{ $physicalText }}</span>
                        </div>
                    @endif

                    <div>
                        <span class="block text-[9.5px] uppercase text-slate-700">Keluhan:</span>
                        <span class="font-bold block leading-tight">{{ $complaintText }}</span>
                    </div>
                @endif
            </div>

            @if ($type === 'intake')
                <!-- Estimasi & DP (Thermal Intake) -->
                <div class="py-2.5 border-b border-dashed border-black space-y-1 text-[10.5px]">
                    <div class="flex justify-between gap-2">
                        <span>Estimasi Biaya</span>
                        <span class="font-bold text-right">
                            @if ($order->is_cost_undetermined || (! $order->estimated_cost && ! $order->total_cost))
                                Menunggu Diagnosa
                            @else
                                Rp {{ number_format((float) ($order->estimated_cost ?: $order->total_cost), 0, ',', '.') }}
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between gap-2 font-bold">
                        <span>Titipan DP</span>
                        <span>Rp {{ number_format($dpAmount, 0, ',', '.') }}</span>
                    </div>
                    <p class="text-[9px] italic pt-1 leading-tight">
                        *Biaya akhir menyesuaikan hasil diagnosa & persetujuan pelanggan.
                    </p>
                </div>

                <!-- Ketentuan & Tanda Tangan (Thermal Intake) -->
                <div class="pt-2.5 space-y-2.5 text-[9.5px] leading-tight">
                    <ol class="list-decimal pl-3.5 space-y-0.5 text-left">
                        <li>Tanda terima ini adalah bukti sah penyerahan & pengambilan unit servis.</li>
                        <li>Pengambilan unit wajib menunjukkan lembar ini atau verifikasi pemilik.</li>
                    </ol>

                    <div class="pt-2 grid grid-cols-2 gap-4 text-center">
                        <div>
                            <div class="border-b border-dotted border-black h-10"></div>
                            <p class="mt-1 font-bold text-[9px]">( {{ $staffDisplayName }} )</p>
                        </div>
                        <div>
                            <div class="border-b border-dotted border-black h-10"></div>
                            <p class="mt-1 font-bold text-[9px]">( {{ $customerDisplayName }} )</p>
                        </div>
                    </div>

                    <div class="p-2 border border-dashed border-black text-center">
                        <p class="font-bold text-[9.5px] uppercase">Lacak Servis Online</p>
                        <p class="text-[8.5px] break-all mt-0.5">{{ $trackingUrl }}</p>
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
                    <div class="flex justify-between pt-1 border-t border-dotted border-black font-bold">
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
                    <div class="flex justify-between font-bold text-xs pt-1 border-t border-dotted border-black">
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
                    <p class="text-[8.5px] break-all mt-0.5">{{ $trackingUrl }}</p>
                </div>

                <p class="text-center font-semibold pt-1">{{ $storeFooterNote }}</p>
            </div>
            @endif
        </div>
    @else
        <!-- ========================================================= -->
        <!-- STANDARD COMMERCIAL DOCUMENT FORMAT (A4 / A5)             -->
        <!-- ========================================================= -->
        <div class="print-standard-doc {{ $format === 'a5' ? 'max-w-xl p-6 sm:p-7' : 'max-w-3xl p-8 sm:p-10' }} mx-auto bg-white rounded-xl border border-slate-200 shadow-md text-slate-900 leading-snug tabular-nums">
            <!-- 1. KOP SURAT 2 KOLOM BERSIH (Kiri: Brand Toko | Kanan: Judul & Nomor Dokumen) -->
            <div class="pb-4 sec-py border-b-2 flex flex-col sm:flex-row print:flex-row sm:items-start print:items-start justify-between gap-6" style="border-color: {{ $receiptThemeColor }};">
                <!-- Kiri: Logo + Info Toko -->
                <div class="flex items-start gap-3.5 min-w-0 flex-1">
                    @if ($store?->logo_path)
                        <img
                            src="{{ asset('storage/' . $store->logo_path) }}"
                            alt="{{ $store->name }}"
                            class="{{ $format === 'a5' ? 'w-11 h-11' : 'w-13 h-13' }} object-contain shrink-0 mt-0.5"
                        >
                    @endif
                    <div class="min-w-0 flex-1">
                        <h1 class="doc-accent {{ $format === 'a5' ? 'text-base sm:text-lg' : 'text-lg sm:text-xl' }} font-extrabold uppercase tracking-tight leading-snug">
                            {{ $storeHeaderTitle }}
                        </h1>
                        @if ($store?->address)
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $store->address }}</p>
                        @endif
                        @if ($store?->phone || $store?->email)
                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">
                                @if ($store?->phone)
                                    <span>Telp/WA: {{ $store->phone }}</span>
                                @endif
                                @if ($store?->phone && $store?->email)
                                    <span class="mx-1.5 text-slate-400">•</span>
                                @endif
                                @if ($store?->email)
                                    <span>{{ $store->email }}</span>
                                @endif
                            </p>
                        @endif
                    </div>
                </div>

                <!-- Kanan: Nama Dokumen, Nomor Order & Tanggal (Tanpa QR agar tidak sempit) -->
                <div class="sm:text-right print:text-right shrink-0">
                    <span class="doc-accent inline-block {{ $format === 'a5' ? 'text-xs' : 'text-sm' }} font-extrabold uppercase tracking-wider leading-tight">
                        {{ $docHeading }}
                    </span>
                    <p class="{{ $format === 'a5' ? 'text-xs sm:text-sm' : 'text-sm sm:text-base' }} font-bold tracking-tight text-slate-900 mt-0.5 leading-none">
                        {{ $order->order_number }}
                    </p>
                    <p class="text-[10.5px] text-slate-500 mt-1">
                        {{ $order->created_at->isoFormat('D MMMM Y, HH:mm') }} WIB
                    </p>
                </div>
            </div>

            <!-- Banner Ringkas Lacak Status + QR Code Sejajar -->
            <div class="py-2.5 px-3.5 my-3.5 print:my-2.5 bg-slate-50 border border-slate-200/90 rounded-lg flex items-center justify-between gap-4">
                <div class="min-w-0">
                    <span class="block font-bold text-slate-900 uppercase tracking-wider text-[10px]">
                        Lacak Status Servis Online
                    </span>
                    <p class="text-[11px] font-medium text-slate-900 break-all mt-0.5">{{ $trackingUrl }}</p>
                    <p class="text-[10px] text-slate-500 mt-0.5">Scan QR di samping untuk memantau progres perbaikan & masa garansi secara real-time.</p>
                </div>
                <div class="bg-white p-1.5 rounded-lg border border-slate-200 inline-flex items-center justify-center shrink-0">
                    {!! $trackingQrSvg !!}
                </div>
            </div>

            <!-- 2. GRID INFORMASI PELANGGAN & PERANGKAT (Ringkas & Padat) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-5 print:gap-4 py-3.5 sec-py border-b border-slate-200 text-xs">
                <!-- Kolom Kiri: Data Pelanggan -->
                <div>
                    <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-2">
                        Informasi Pelanggan
                    </h3>
                    <dl class="space-y-1 text-[11.5px]">
                        <div class="grid grid-cols-[84px_1fr] gap-2">
                            <dt class="text-slate-500">Pelanggan</dt>
                            <dd class="font-semibold text-slate-900">{{ $customerDisplayName }}</dd>
                        </div>
                        <div class="grid grid-cols-[84px_1fr] gap-2">
                            <dt class="text-slate-500">No. Telepon</dt>
                            <dd class="font-medium text-slate-900">{{ $order->customer?->phone ?: '-' }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Kolom Kanan: Identitas Perangkat -->
                <div class="sm:border-l print:border-l sm:border-slate-200 print:border-slate-200 sm:pl-5 print:pl-4">
                    <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-2">
                        Identitas Perangkat
                    </h3>
                    <dl class="space-y-1 text-[11.5px]">
                        <div class="grid grid-cols-[84px_1fr] gap-2">
                            <dt class="text-slate-500">Perangkat</dt>
                            <dd class="font-semibold text-slate-900 leading-snug">{{ $deviceName }}</dd>
                        </div>
                        <div class="grid grid-cols-[84px_1fr] gap-2">
                            <dt class="text-slate-500">IMEI / SN</dt>
                            <dd class="font-mono text-slate-900 break-all">{{ $imei ?: '-' }}</dd>
                        </div>
                        @if ($type === 'intake')
                            <div class="grid grid-cols-[84px_1fr] gap-2">
                                <dt class="text-slate-500">Kelengkapan</dt>
                                <dd class="text-slate-900 leading-snug">{{ $kelengkapan }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </div>

            @if ($type === 'intake')
                <!-- 3. KELUHAN & KONDISI FISIK AWAL (Khusus Tanda Terima Serah Terima Unit) -->
                <div class="py-3.5 sec-py space-y-3 print:space-y-2 border-b border-slate-200 text-xs">
                    <div>
                        <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-1.5">
                            Keluhan & Masalah Unit
                        </h3>
                        <div class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-slate-900 leading-relaxed">
                            {{ $complaintText }}
                        </div>
                    </div>

                    @if (count($physicalItems) > 0)
                        <div class="sec-keep">
                            <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-1.5">
                                Kondisi Fisik Awal Saat Diterima
                            </h3>
                            <div class="border border-slate-200 rounded-lg overflow-hidden">
                                <table class="w-full text-xs text-left text-slate-900">
                                    <thead class="bg-slate-50 uppercase text-[10px] font-bold text-slate-500 border-b border-slate-200">
                                        <tr>
                                            <th class="tbl-td py-1.5 px-3 w-1/2">Komponen Pemeriksaan</th>
                                            <th class="tbl-td py-1.5 px-3 w-1/2">Kondisi Tercatat</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($physicalItems as $item)
                                            <tr>
                                                <td class="tbl-td py-1.5 px-3 text-slate-500 w-1/2">{{ $item['label'] ?: 'Kondisi Umum' }}</td>
                                                <td class="tbl-td py-1.5 px-3 font-medium text-slate-900 w-1/2">{{ $item['value'] }}</td>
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
                <!-- 4A. TANDA TERIMA (INTAKE): KETENTUAN + ESTIMASI BIAYA & DP -->
                <div class="py-3.5 sec-py sec-keep border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-5 print:gap-4 text-xs">
                    <div>
                        <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-1.5">
                            Ketentuan Penyerahan Unit
                        </h3>
                        <ol class="list-decimal pl-4 space-y-1 text-[11px] text-slate-500 leading-relaxed">
                            <li>Tanda terima ini adalah bukti sah penyerahan & kepemilikan saat pengambilan unit.</li>
                            <li>Pengambilan unit wajib menunjukkan lembar tanda terima ini atau verifikasi pemilik.</li>
                            <li>Estimasi biaya dan tindakan perbaikan akan dikonfirmasi sebelum pengerjaan dilakukan.</li>
                        </ol>
                    </div>

                    <div class="bg-slate-50 p-3.5 print:p-3 rounded-lg border border-slate-200 space-y-2">
                        <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider">
                            Estimasi Biaya & Titipan DP
                        </h3>
                        <div class="flex items-center justify-between text-xs pt-1">
                            <span class="text-slate-500">Estimasi Biaya</span>
                            <span class="font-bold text-slate-900">
                                @if ($order->is_cost_undetermined || (! $order->estimated_cost && ! $order->total_cost))
                                    Menunggu Diagnosa / Konfirmasi Teknisi
                                @else
                                    Rp {{ number_format((float) ($order->estimated_cost ?: $order->total_cost), 0, ',', '.') }}
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs pt-1.5 border-t border-slate-200">
                            <span class="text-slate-500">Titipan Uang Muka (DP)</span>
                            <span class="font-bold text-slate-900">
                                Rp {{ number_format($dpAmount, 0, ',', '.') }}
                            </span>
                        </div>
                        <p class="text-[10px] text-slate-500 italic pt-0.5 leading-snug">
                            *Biaya akhir menyesuaikan hasil diagnosa & persetujuan pelanggan.
                        </p>
                    </div>
                </div>
            @else
                <!-- 4B. NOTA SERVIS (RECEIPT): TABEL RINCIAN BIAYA -->
                <div class="py-3.5 sec-py sec-keep border-b border-slate-200">
                    <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-2">
                        Rincian Perbaikan & Suku Cadang
                    </h3>
                    <div class="border border-slate-200 rounded-lg overflow-hidden">
                        <table class="w-full text-xs text-left text-slate-900">
                            <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200 font-bold">
                                <tr>
                                    <th class="tbl-td py-2 px-3 w-10 text-center">No</th>
                                    <th class="tbl-td py-2 px-3">Deskripsi Layanan / Sparepart</th>
                                    <th class="tbl-td py-2 px-3 text-right w-36">Biaya</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($order->items as $index => $item)
                                    <tr>
                                        <td class="tbl-td py-2 px-3 text-center text-slate-500">{{ $index + 1 }}</td>
                                        <td class="tbl-td py-2 px-3 font-medium text-slate-900">{{ $item->name }}</td>
                                        <td class="tbl-td py-2 px-3 text-right font-semibold text-slate-900">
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
                <div class="py-3.5 sec-py sec-keep border-b border-slate-200 grid grid-cols-1 sm:grid-cols-2 print:grid-cols-2 gap-5 print:gap-4 text-xs">
                    <!-- Kiri: Ketentuan & Masa Garansi -->
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider">
                                Ketentuan Servis & Garansi
                            </h3>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide border border-slate-300 bg-slate-50 text-slate-900">
                                {{ $warrantyDays > 0 ? "Garansi {$warrantyDays} Hari" : 'Tanpa Garansi' }}
                            </span>
                        </div>

                        @if (! empty($warrantyTermsLines))
                            <div class="space-y-1 text-[10.5px] text-slate-500 leading-relaxed">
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
                            <ol class="list-decimal pl-4 space-y-1 text-[10.5px] text-slate-500 leading-relaxed">
                                <li>Nota ini adalah bukti sah kepemilikan & klaim garansi servis.</li>
                                @if ($warrantyDays > 0)
                                    <li>Garansi berlaku {{ $warrantyDays }} hari sejak tanggal pengambilan untuk kerusakan & komponen yang sama.</li>
                                @endif
                                <li>Garansi gugur apabila segel rusak, terkena cairan, jatuh, atau kesalahan pemakaian.</li>
                            </ol>
                        @endif
                    </div>

                    <!-- Kanan: Ringkasan Tagihan -->
                    <div class="space-y-2 bg-slate-50 p-4 print:p-3 rounded-lg border border-slate-200 self-start">
                        <h3 class="sec-title text-[11px] font-bold uppercase tracking-wider mb-1">
                            Ringkasan Pembayaran
                        </h3>

                        @if ($order->is_cost_undetermined)
                            <div class="p-2.5 rounded-lg bg-white border border-slate-200">
                                <span class="block text-[10px] uppercase tracking-wider font-bold text-slate-500">Status Biaya</span>
                                <p class="text-xs font-semibold mt-0.5 text-slate-900">Menunggu Diagnosa / Konfirmasi Teknisi</p>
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
                                <span class="font-bold text-slate-900 text-sm">Rp {{ number_format($order->total_cost, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between text-slate-500">
                                <span>Telah Dibayar</span>
                                <span class="font-semibold text-slate-900">Rp {{ number_format($order->paid_amount, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-slate-200">
                                @if ($order->total_cost > 0 && $order->remaining_balance <= 0)
                                    <span class="font-bold text-slate-900">Status Tagihan</span>
                                    <span class="badge-lunas inline-flex items-center px-2.5 py-0.5 rounded-md border border-emerald-600 bg-emerald-50 text-emerald-700 font-extrabold tracking-wider uppercase text-xs">
                                        LUNAS
                                    </span>
                                @else
                                    <span class="font-bold text-slate-900">Sisa Tagihan</span>
                                    <span class="font-extrabold text-base text-slate-900">
                                        Rp {{ number_format($order->remaining_balance, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <!-- 6. TANDA TANGAN + NAMA TERANG & CATATAN KAKI -->
            <div class="pt-4 sec-py sig-container">
                <div class="grid grid-cols-2 gap-8 sm:gap-12 text-center text-xs">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">
                            {{ $type === 'intake' ? 'Petugas Penerima Toko' : 'Hormat Kami, Teknisi / Kasir' }}
                        </p>
                        <div class="sig-space h-14 sm:h-16 border-b border-slate-400 max-w-[200px] mx-auto"></div>
                        <p class="mt-1.5 font-bold text-slate-900 text-[11.5px]">( {{ $staffDisplayName }} )</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-500">Pelanggan</p>
                        <div class="sig-space h-14 sm:h-16 border-b border-slate-400 max-w-[200px] mx-auto"></div>
                        <p class="mt-1.5 font-bold text-slate-900 text-[11.5px]">( {{ $customerDisplayName }} )</p>
                    </div>
                </div>

                @if ($storeFooterNote)
                    <p class="mt-4 pt-2.5 border-t border-dashed border-slate-200 text-center text-[10.5px] text-slate-500">
                        {{ $storeFooterNote }}
                    </p>
                @endif
            </div>
        </div>
    @endif
</div>
