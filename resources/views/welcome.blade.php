<x-layouts.landing title="SEMAPON — Aplikasi Manajemen Servis HP">
    @push('styles')
        <style>
            @media (prefers-reduced-motion: no-preference) {
                #solusi [x-show^="roleIndex"], #faq details[open] > p {
                    animation: landing-enter .4s ease-out;
                }
                @supports (animation-timeline: view()) {
                    main > section:not(.landing-hero) > .landing-wrap,
                    main > section.landing-wrap > *, footer > .landing-wrap {
                        animation: landing-enter linear both;
                        animation-timeline: view();
                        animation-range: entry 0% entry 22%;
                    }
                }
                .landing-wrap article {
                    transition: translate .25s ease, box-shadow .25s ease;
                }
                .landing-wrap article:hover {
                    translate: 0 -4px;
                    box-shadow: 0 12px 24px #102b6410;
                }
                #harga tr { transition: color .2s, background-color .2s; }
            }
        </style>
    @endpush

    <section class="landing-hero relative isolate overflow-hidden px-4 pt-14 pb-16 sm:pt-20 sm:pb-24">
        <div class="relative mx-auto max-w-5xl text-center">
            <h1 class="text-[clamp(2.5rem,6vw,5rem)] leading-[1.06] font-bold tracking-[-0.055em] text-[#0c2047]">
                Kelola toko servis HP<br class="hidden sm:block">
                <span class="relative inline-block text-primary-600">tanpa ribet.
                    <svg aria-hidden="true" class="absolute -bottom-[0.14em] left-0 h-[0.19em] w-full" viewBox="0 0 420 18" preserveAspectRatio="none" fill="none">
                        <path d="M3 15Q172 -10 416 10Q214 4 3 17Z" fill="#85baff"/>
                    </svg>
                </span>
            </h1>
            <p class="mx-auto mt-7 max-w-[615px] text-base leading-relaxed text-balance text-slate-600 sm:text-lg">Catat order, bagi tugas teknisi, dan pantau stok suku cadang. Pelanggan bisa cek status servis tanpa perlu menghubungi toko.</p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-3 max-sm:[&>a]:px-3 max-[360px]:[&>a]:w-full max-[360px]:[&>a]:justify-center">
                <a href="{{ route('register') }}" class="inline-flex h-12 items-center gap-2 rounded-lg bg-primary-600 px-5 text-sm font-semibold text-white shadow-lg shadow-blue-600/15 transition hover:bg-primary-700 sm:h-14 sm:px-7 sm:text-base">
                    Mulai Gratis <i data-lucide="arrow-right" class="size-5"></i>
                </a>
                <a href="{{ route('tracking.lookup') }}" class="inline-flex h-12 items-center gap-2 rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold transition hover:border-primary-500 hover:text-primary-600 sm:h-14 sm:px-7 sm:text-base">
                    Cek Status Servis <i data-lucide="scan-search" class="size-5"></i>
                </a>
            </div>
        </div>

        <x-order.preview />
    </section>

    <x-feature-cards />

    <x-feature-overview />

    <x-role-solutions />

    <section id="cara-kerja" aria-labelledby="cara-kerja-title" class="scroll-mt-20 bg-white">
        <div class="landing-wrap grid gap-8 border-b border-slate-200 py-16 lg:grid-cols-2 lg:gap-x-12 lg:px-4 lg:py-24">
            <div class="lg:self-end">
                <p class="mb-4 text-sm font-semibold text-primary-600">Cara kerja</p>
                <h2 id="cara-kerja-title" class="max-w-md text-3xl font-bold tracking-tight text-balance sm:text-5xl sm:leading-[1.12]">Mulai dari order pertama Anda</h2>
            </div>
            <ol class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
                @foreach ([
                    ['Siapkan profil toko', 'Isi nama toko, kontak, daftar jasa, dan teknisi yang bertugas.'],
                    ['Terima perangkat', 'Buat order dan serahkan nota berisi kode pelacakan kepada pelanggan.'],
                    ['Selesaikan servis', 'Perbarui status, kirim kabar ke pelanggan, dan catat pembayaran saat perangkat diambil.'],
                ] as [$title, $text])
                    <li class="relative flex items-start gap-4 pb-8 last:pb-0 before:absolute before:inset-y-0 before:left-6 before:border-l-2 before:border-primary-200 last:before:hidden sm:gap-5">
                        <span class="relative grid size-12 shrink-0 place-items-center rounded-full border-4 border-primary-100 bg-primary-600 text-lg font-semibold text-white">{{ $loop->iteration }}</span>
                        <div>
                            <h3 class="text-xl font-semibold tracking-tight">{{ $title }}</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600 sm:text-base">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
            <a href="{{ route('register') }}" class="inline-flex h-12 items-center gap-2 place-self-start rounded-lg bg-primary-600 px-5 text-sm font-semibold text-white shadow-lg shadow-blue-600/15 transition hover:bg-primary-700 sm:h-14 sm:px-7 sm:text-base">
                Daftarkan toko <i data-lucide="arrow-right" class="size-5"></i>
            </a>
        </div>
    </section>

    <section id="harga" class="scroll-mt-20 bg-white py-16 lg:py-24">
        <div class="landing-wrap lg:px-4">
            <p class="mb-4 text-center text-sm font-semibold text-primary-600">Paket & Harga</p>
            <h2 id="harga-title" class="text-center text-3xl font-bold tracking-tight sm:text-5xl">Pilih paket untuk toko Anda</h2>
            @php
                $plans = \App\Models\Plan::active()->orderBy('sort_order')->get();
                $entitlements = $plans->map(fn ($plan): array => [
                    'orders' => $plan->max_orders_monthly,
                    'technicians' => $plan->max_technicians,
                ] + \App\Services\PlanAccess::forPlan($plan));
                $limits = ['orders' => 'Order per bulan', 'technicians' => 'Teknisi aktif'] + \App\Services\PlanAccess::LIMITS;
            @endphp
            @if ($plans->isEmpty())
                <p class="mt-8 text-center text-slate-600">Belum ada paket yang tersedia.</p>
            @else
                @if ($plans->count() > 1)
                    <p class="mt-6 flex items-center justify-center gap-2 text-xs text-slate-500 md:hidden">
                        <i data-lucide="move-horizontal" class="size-4"></i>Geser untuk membandingkan paket
                    </p>
                @endif
                <div class="relative mt-4 overflow-x-auto focus-visible:outline-primary-600 md:mt-10" tabindex="0" role="region" aria-labelledby="harga-title">
                    <table class="w-full table-fixed border-collapse text-left text-sm sm:text-base" style="min-width: calc(8.5rem + {{ $plans->count() * 11 }}rem)">
                        <caption class="sr-only">Perbandingan harga dan fitur paket Semapon</caption>
                        <thead>
                            <tr class="border-b border-slate-200">
                                <th scope="col" class="sticky left-0 w-[8.5rem] bg-white py-5 pr-3 font-medium md:w-1/4 lg:px-5">Paket</th>
                                @foreach ($plans as $plan)
                                    <th scope="col" class="px-3 py-5 lg:px-5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-lg font-semibold break-words lg:text-xl">{{ $plan->name }}</span>
                                            @if ($plan->is_recommended)
                                                <span class="rounded-lg bg-primary-50 px-2 py-1 text-xs font-semibold text-primary-700">Rekomendasi</span>
                                            @endif
                                        </div>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 border-b border-slate-200">
                            <tr class="align-top">
                                <th scope="row" class="sticky left-0 bg-white py-7 pr-3 font-medium lg:px-5">Harga</th>
                                @foreach ($plans as $plan)
                                    <td class="px-3 py-7 lg:px-5">
                                        <p class="text-2xl font-bold tracking-tight lg:text-3xl xl:text-4xl">Rp{{ number_format($plan->price_monthly, 0, ',', '.') }}</p>
                                        <p class="mt-1 text-sm text-slate-500">per bulan</p>
                                        <a href="{{ route('register') }}" class="mt-4 inline-flex w-full justify-center rounded-lg px-3 py-3 text-sm font-semibold text-white transition lg:w-auto lg:px-6 {{ $plan->is_recommended ? 'bg-primary-600 hover:bg-primary-700' : 'bg-[#10234a] hover:bg-primary-700' }}">
                                            Daftar Gratis<span class="sr-only"> untuk paket {{ $plan->name }}</span>
                                        </a>
                                    </td>
                                @endforeach
                            </tr>
                            @foreach (['Batas penggunaan' => $limits, 'Fitur' => \App\Services\PlanAccess::FLAGS] as $group => $rows)
                                <tr class="bg-slate-50">
                                    <th colspan="{{ $plans->count() + 1 }}" class="py-3 font-semibold lg:px-5">
                                        <span class="sticky left-0">{{ $group }}</span>
                                    </th>
                                </tr>
                                @foreach ($rows as $key => $label)
                                    <tr class="group hover:bg-primary-50">
                                        <th scope="row" class="sticky left-0 bg-white py-4 pr-3 font-normal text-slate-600 group-hover:bg-primary-50 lg:px-5">{{ $label }}</th>
                                        @foreach ($entitlements as $features)
                                            <td class="px-3 py-4 font-medium lg:px-5">
                                                @if (isset($limits[$key]))
                                                    {{ $features[$key] ?? 'Tanpa batas' }}
                                                @elseif ($key === 'full_excel' ? \App\Services\PlanAccess::canExportExcel($features, 0, true) : $features[$key])
                                                    <i data-lucide="check" class="size-5 stroke-[2.5] text-emerald-600" aria-hidden="true"></i>
                                                    <span class="sr-only">Tersedia</span>
                                                @else
                                                    <i data-lucide="minus" class="size-5 text-slate-400" aria-hidden="true"></i>
                                                    <span class="sr-only">Tidak tersedia</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <section id="faq" aria-labelledby="faq-title" class="scroll-mt-20 bg-[#f1f6ff] py-16 lg:py-24">
        <div class="landing-wrap grid items-start gap-8 lg:grid-cols-[2fr_3fr] lg:gap-12 lg:px-4">
            <div class="lg:sticky lg:top-28">
                <p class="mb-4 text-sm font-semibold text-primary-600">FAQ</p>
                <h2 id="faq-title" class="max-w-md text-3xl font-bold tracking-tight text-balance sm:text-5xl sm:leading-[1.12]">Pertanyaan yang sering diajukan</h2>
                <a href="#harga" class="mt-6 inline-flex items-center gap-2 font-semibold text-primary-600 hover:underline">
                    Bandingkan paket <i data-lucide="arrow-up" class="size-5" aria-hidden="true"></i>
                </a>
            </div>
            <div class="space-y-3">
                @foreach ([
                    ['Apakah saya bisa menggunakan Semapon secara gratis?', 'Bisa. Daftarkan toko dan mulai dengan paket Gratis untuk mencatat order, mengatur jasa, dan memantau stok. Lihat tabel Paket & Harga untuk mengecek batas penggunaan tiap fitur.'],
                    ['Apa yang perlu disiapkan untuk order pertama?', 'Lengkapi nama dan kontak toko, lalu tambahkan jasa dan teknisi. Saat menerima perangkat, catat data pelanggan, jenis perangkat, dan keluhannya.'],
                    ['Bisakah saya mengelola beberapa toko?', 'Bisa. Setiap toko memiliki daftar order, teknisi, stok, dan laporan keuangannya sendiri.'],
                    ['Apakah pelanggan perlu membuat akun?', 'Tidak. Pelanggan cukup memilih Cek Status Servis di beranda dan memasukkan nomor order dari nota. Mereka juga bisa membuka tautan pelacakan yang dikirim toko lewat WhatsApp.'],
                    ['Bagaimana cara membagi pekerjaan antar teknisi?', 'Pilih teknisi yang bertanggung jawab untuk setiap order. Teknisi bisa melihat antrean tugas dan membaca keluhan pelanggan di detail order.'],
                    ['Bagaimana cara mencatat suku cadang yang terpakai?', 'Tambahkan suku cadang dan jumlah yang digunakan ke order servis. Semapon akan memperbarui stok dan memasukkan biaya komponen ke rincian order.'],
                    ['Ukuran nota apa saja yang bisa dicetak?', 'Anda bisa mencetak nota dengan printer termal atau memilih ukuran kertas A5 dan A4. Sesuaikan ukuran cetak dengan printer di toko.'],
                    ['Bisakah saya menampilkan logo toko pada nota?', 'Bisa jika paket Anda mendukung fitur Logo toko pada nota. Anda juga bisa mengecek pilihan judul, warna, dan teks bagian bawah nota di tabel Paket & Harga.'],
                    ['Apakah laporan bisa diunduh dalam format Excel?', 'Bisa. Jumlah ekspor Excel per bulan dan rentang tanggal laporan bergantung pada paket toko. Untuk mengunduh beberapa laporan sekaligus, pilih paket yang mendukung Excel gabungan dari Keuangan.'],
                    ['Bagaimana cara mengganti paket?', 'Sebagai pemilik toko, buka menu Paket & Langganan. Pilih paket dan periode, lalu selesaikan pembayaran. Paket aktif otomatis setelah pembayaran dikonfirmasi.'],
                ] as [$question, $answer])
                    <details @if ($loop->first) open @endif class="group rounded-2xl border border-blue-900/10 bg-white open:border-primary-200 open:shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-2xl p-4 font-semibold transition-colors group-open:text-primary-600 hover:text-primary-600 focus-visible:outline-primary-600 sm:px-6 sm:py-5 sm:text-lg [&::-webkit-details-marker]:hidden">
                            {{ $question }}
                            <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-primary-50 text-primary-600 group-open:bg-primary-600 group-open:text-white">
                                <i data-lucide="plus" class="size-5 group-open:hidden"></i>
                                <i data-lucide="minus" class="hidden size-5 group-open:block"></i>
                            </span>
                        </summary>
                        <p class="px-4 pb-5 text-sm leading-relaxed text-slate-600 sm:pr-16 sm:pb-6 sm:pl-6 sm:text-base">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.landing>
