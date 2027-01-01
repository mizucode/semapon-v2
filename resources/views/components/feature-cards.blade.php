<section id="fitur" class="landing-wrap scroll-mt-20 py-16 lg:px-4 lg:py-24">
    <p class="mb-4 text-sm font-semibold text-primary-600">Fitur Semapon</p>
    <h2 class="max-w-2xl text-3xl font-bold tracking-tight text-balance sm:text-5xl sm:leading-[1.12]">Dari meja penerimaan sampai kasir</h2>
    <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:mt-12 lg:grid-cols-3 xl:gap-6">
        @foreach ([
            ['order', 'clipboard-list', 'Order servis', 'Catat keluhan, kondisi perangkat, dan estimasi biaya. Cetak tanda terima saat pelanggan menyerahkan HP.'],
            ['teknisi', 'wrench', 'Teknisi dan komisi', 'Bagikan pekerjaan ke teknisi dan lihat komisi dari setiap perbaikan yang selesai.'],
            ['stok', 'package', 'Stok dan suku cadang', 'Pantau sisa stok saat teknisi memakai komponen untuk perbaikan.'],
            ['pelanggan', 'messages-square', 'Kabar untuk pelanggan', 'Kirim tautan pelacakan melalui WhatsApp agar pelanggan bisa memeriksa sendiri status servis.'],
            ['nota', 'printer', 'Cetak nota', 'Cetak rincian biaya jasa, komponen, dan garansi pada kertas thermal, A5, atau A4.'],
            ['keuangan', 'chart-no-axes-combined', 'Laporan keuangan', 'Periksa pemasukan, pengeluaran, dan saldo kas masing-masing toko.'],
        ] as [$id, $icon, $title, $description])
            <article id="{{ $id }}" class="scroll-mt-28 rounded-2xl bg-primary-50 p-5 text-[#082140] xl:p-6">
                <div class="mb-6 grid size-14 place-items-center rounded-[19px] border-[6px] border-primary-200 bg-primary-600 text-white shadow-lg shadow-primary-600/10 sm:mb-8 sm:size-[68px] sm:rounded-[22px]">
                    <i data-lucide="{{ $icon }}" class="size-7 stroke-[1.7] sm:size-8" aria-hidden="true"></i>
                </div>
                <h3 class="text-xl font-semibold tracking-tight xl:text-[22px]">{{ $title }}</h3>
                <p class="mt-4 text-base leading-relaxed">{{ $description }}</p>
            </article>
        @endforeach
    </div>
</section>
