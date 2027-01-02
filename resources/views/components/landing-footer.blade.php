@props(['homeUrl' => ''])

<footer class="bg-white text-[#10234a]">
    <div class="landing-wrap grid grid-cols-2 gap-x-5 gap-y-9 py-12 text-sm sm:grid-cols-4 lg:grid-cols-[1.65fr_1fr_1fr_0.9fr_1.1fr] lg:px-4 lg:py-16 xl:gap-x-10">
        <div class="col-span-full lg:col-span-1">
            <a href="{{ route('home') }}" class="inline-block">
                <img src="{{ asset('assets/logo/semapon-logo-primary.svg') }}" alt="SEMAPON" class="h-8 xl:h-9">
            </a>
            <p class="mt-5 font-semibold">Aplikasi Manajemen Servis HP</p>
            <p class="mt-2 leading-relaxed text-slate-600">Catat order, bagi tugas teknisi, dan pantau stok suku cadang. Pelanggan bisa cek status servis tanpa perlu menghubungi toko.</p>
        </div>

        @foreach ([
            'Fitur Servis' => ['order' => 'Order servis', 'pelanggan' => 'Kabar untuk pelanggan', 'nota' => 'Cetak nota', 'fitur' => 'Semua fitur'],
            'Kelola Toko' => ['teknisi' => 'Teknisi dan komisi', 'stok' => 'Stok dan suku cadang', 'keuangan' => 'Laporan keuangan'],
            'Panduan' => ['solusi' => 'Solusi Semapon', 'cara-kerja' => 'Cara kerja', 'harga' => 'Paket & Harga', 'faq' => 'FAQ'],
        ] as $heading => $links)
            <div>
                <h2 class="mb-5 text-base font-bold">{{ $heading }}</h2>
                <ul class="space-y-3 text-slate-600">
                    @foreach ($links as $id => $label)
                        <li><a href="{{ $homeUrl }}#{{ $id }}" class="hover:text-primary-600">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        <div>
            <h2 class="mb-5 text-base font-bold">Akses Cepat</h2>
            <ul class="space-y-3 text-slate-600">
                @foreach ([
                    ['register', 'store', 'Daftar Toko'],
                    ['login', 'log-in', 'Masuk'],
                    ['help', 'life-buoy', 'Pusat Bantuan'],
                    ['tracking.lookup', 'scan-search', 'Cek Status Servis'],
                ] as [$route, $icon, $label])
                    <li>
                        <a href="{{ route($route) }}" class="group inline-flex items-start gap-2 hover:text-primary-600">
                            <i data-lucide="{{ $icon }}" class="mt-0.5 size-4 shrink-0 text-slate-400 group-hover:text-primary-600" aria-hidden="true"></i>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div class="landing-wrap flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 py-7 text-xs text-slate-500 sm:text-sm lg:px-4 lg:py-10">
        <p>© {{ date('Y') }} Semapon by Kiranatech Solutions. All Rights Reserved.</p>
        <div class="flex flex-wrap gap-5">
            <a href="{{ route('terms') }}" class="hover:text-primary-600">Ketentuan Layanan</a>
            <a href="{{ route('privacy') }}" class="hover:text-primary-600">Kebijakan Privasi</a>
        </div>
    </div>
</footer>
