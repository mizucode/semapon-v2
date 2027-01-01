@php
    $roles = [
        ['Pemilik Toko', 'store', 'Pantau order dan keuangan dari satu tempat', [
            ['Harus tanya tim untuk tahu berapa HP yang masih mengantre.', 'Lihat jumlah order aktif dan perangkat siap diambil di halaman servis.'],
            ['Catatan pemasukan dan pengeluaran tersebar di beberapa buku.', 'Periksa pemasukan, pengeluaran, dan saldo kas tiap toko.'],
            ['Komisi teknisi harus dihitung ulang dari tumpukan nota.', 'Cek komisi teknisi dari setiap perbaikan yang selesai.'],
        ]],
        ['Admin', 'clipboard-list', 'Simpan detail sejak HP diterima', [
            ['Keluhan pelanggan sering terlewat saat pergantian sif.', 'Catat keluhan dan kondisi awal HP di order servis.'],
            ['Sulit mencari perangkat saat pelanggan datang kembali.', 'Temukan order lewat nomor servis atau nama pelanggan.'],
            ['Pelanggan berulang kali menanyakan progres lewat chat.', 'Kirim tautan pelacakan melalui WhatsApp saat menerima order.'],
        ]],
        ['Teknisi', 'wrench', 'Ikuti pekerjaan dari antrean hingga selesai', [
            ['Dua teknisi bisa mengambil pekerjaan yang sama.', 'Tetapkan teknisi yang menangani setiap order.'],
            ['Harus kembali ke meja depan untuk memastikan keluhan.', 'Baca keluhan pelanggan langsung di detail perangkat.'],
            ['Pemakaian komponen sering lupa dicatat.', 'Masukkan suku cadang yang dipakai ke order agar stok ikut diperbarui.'],
        ]],
        ['Kasir', 'receipt-text', 'Siapkan nota dari rincian order', [
            ['Biaya komponen terlewat saat menghitung total.', 'Periksa rincian jasa dan komponen pada order sebelum pembayaran.'],
            ['Harus menulis ulang masa garansi untuk pelanggan.', 'Cantumkan informasi garansi pada nota servis.'],
            ['Format nota tidak cocok dengan printer toko.', 'Pilih ukuran cetak thermal, A5, atau A4 sesuai printer.'],
        ]],
        ['Pelanggan', 'user-round', 'Cek progres servis dari rumah', [
            ['Nomor servis sulit ditemukan di antara banyak chat.', 'Simpan tanda terima yang mencantumkan nomor order.'],
            ['Harus menelepon toko untuk menanyakan perbaikan.', 'Buka tautan pelacakan dari toko untuk melihat status terbaru.'],
            ['Sudah datang ke toko, ternyata HP belum selesai.', 'Pastikan status sudah “Siap Diambil” sebelum berangkat.'],
        ]],
    ];
@endphp

<section id="solusi" aria-labelledby="solusi-title" class="scroll-mt-20 bg-[#f1f6ff] py-16 lg:py-24" x-data="{ roleIndex: 0, selected: 0 }">
    <div class="landing-wrap grid items-stretch gap-8 lg:grid-cols-[34%_1fr] lg:gap-16 lg:px-4">
        <div class="lg:flex lg:flex-col">
            <h2 id="solusi-title" class="text-3xl leading-[1.12] font-bold tracking-tight text-balance sm:text-[42px]">Apa kendala Anda di toko servis?</h2>
            <p class="mt-4 leading-relaxed text-slate-600">Pilih peran Anda, lalu buka kendala yang sering Anda hadapi.</p>
            <div role="group" aria-label="Pilih peran" class="mt-6 flex flex-wrap gap-2 lg:grow lg:flex-col lg:justify-between">
                @foreach ($roles as [$role, $icon])
                    <button type="button" class="group flex cursor-pointer items-center gap-2 rounded-lg border border-blue-900/10 bg-white px-3 py-3 text-sm font-semibold text-slate-700 hover:border-blue-500 aria-pressed:border-primary-600 aria-pressed:bg-primary-600 aria-pressed:text-white lg:gap-3 lg:px-5 lg:text-base"
                        :aria-pressed="roleIndex === {{ $loop->index }}" @click="roleIndex = {{ $loop->index }}; selected = 0">
                        <i data-lucide="{{ $icon }}" class="size-4 lg:size-5"></i>{{ $role }}
                        <i data-lucide="arrow-right" class="ml-auto hidden size-5 lg:group-aria-pressed:block"></i>
                    </button>
                @endforeach
            </div>
        </div>
        <div class="rounded-3xl bg-[#102b64] p-5 text-white sm:p-9 lg:p-10">
            @foreach ($roles as [$role, $icon, $solutionTitle, $pairs])
                <div x-show="roleIndex === {{ $loop->index }}" @if (!$loop->first) x-cloak @endif>
                    <div class="flex items-center gap-3 text-sm font-semibold text-blue-200">
                        <span class="grid size-10 place-items-center rounded-xl bg-blue-200/10"><i data-lucide="{{ $icon }}" class="size-5"></i></span>
                        Solusi Semapon untuk {{ $role }}
                    </div>
                    <h3 class="my-6 text-2xl leading-tight font-semibold tracking-tight text-balance sm:text-3xl">{{ $solutionTitle }}</h3>
                    <div class="space-y-3">
                        @foreach ($pairs as [$problem, $solution])
                            @php($answerId = 'solusi-'.$loop->parent->index.'-'.$loop->index)
                            <div class="rounded-lg border border-white/15" :class="selected === {{ $loop->index }} ? 'bg-[#e2eeff] text-[#102b64]' : 'bg-white/5'">
                                <h4>
                                    <button type="button" class="group flex w-full cursor-pointer items-center gap-3 rounded-lg p-4 text-left text-sm leading-relaxed font-semibold hover:underline sm:gap-4 sm:p-5 sm:text-base"
                                        aria-controls="{{ $answerId }}" :aria-expanded="selected === {{ $loop->index }}"
                                        @click="selected = selected === {{ $loop->index }} ? null : {{ $loop->index }}">
                                        <span class="font-mono text-sm text-blue-200 group-aria-expanded:text-primary-600">0{{ $loop->iteration }}</span>
                                        {{ $problem }}
                                        <i data-lucide="plus" class="ml-auto size-5 shrink-0 transition-transform group-aria-expanded:rotate-45"></i>
                                    </button>
                                </h4>
                                <p id="{{ $answerId }}" x-show="selected === {{ $loop->index }}" x-cloak class="pr-6 pb-5 pl-11 text-sm leading-relaxed text-blue-900 sm:pr-12 sm:pl-[52px] sm:text-base">{{ $solution }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
