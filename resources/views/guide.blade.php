@php
    $chapters = [
        'order' => ['clipboard-list', 'Orderan Servis', [
            'Menerima perangkat dan membuat order' => [
                'Buka Orderan Servis lalu pilih Tambah Servis. Di ponsel, ketuk tombol +. Jika tombol terkunci, minta pemilik memeriksa kuota order di Paket Langganan.',
                'Pilih Terdaftar untuk mencari pelanggan lewat nama atau nomor HP. Cocokkan nomor WhatsApp sebelum memilih. Untuk Pelanggan Baru, isi nama, nomor HP aktif dan alamat.',
                'Pilih perangkat yang sudah terdaftar atau isi merek dan model HP. Tambahkan warna, varian dan IMEI atau nomor seri agar unit yang mirip mudah dibedakan.',
                'Isi Keluhan Utama Kerusakan dengan gejala dan waktu kejadian. Contohnya, “HP mati setelah terkena air kemarin, sempat menyala saat diisi daya.” Catat kelengkapan seperti casing, SIM dan pengisi daya.',
                'Periksa layar, bodi, kamera, tombol dan port bersama pelanggan. Gunakan Foto atau Galeri untuk mendokumentasikan kondisi awal. Tunggu unggahan selesai. Minta izin sebelum mencatat PIN jika diperlukan untuk pengujian.',
                'Pilih teknisi bila sudah ada. Isi perkiraan biaya dan waktu selesai. Jika masih perlu pemeriksaan, pilih Menunggu hasil diagnosa untuk biaya dan Belum ditentukan untuk waktu selesai.',
                'Isi Uang Muka / DP sesuai uang yang diterima, atau 0 jika belum ada pembayaran. Periksa kembali nomor pelanggan dan data unit, lalu pilih Buat Order.',
                'Buka detail order, cocokkan nomor order dan berikan Tanda Terima kepada pelanggan. Simpan nomor ini untuk pencarian dan pelacakan.',
            ],
            'Mencari order, mengoreksi data dan menugaskan teknisi' => [
                'Di Orderan Servis, cari nomor nota, nama, nomor HP atau tipe HP. Gunakan filter status dan teknisi untuk mempersempit antrean. Kosongkan filter jika order lama tidak muncul.',
                'Buka detail dan cocokkan perangkat dengan data penerimaan. Untuk memperbaiki keluhan atau data unit, pilih Edit Order, baca pemberitahuan, lalu pilih Lanjutkan Edit Order. Simpan perubahan dan cek kembali dokumen yang sudah dicetak.',
                'Pada Teknisi Bertugas, pilih Ganti Teknisi jika sudah ada petugas. Pilih teknisi aktif lalu Simpan Penugasan. Gunakan Antrean Terbuka bila belum ada teknisi yang bertanggung jawab.',
            ],
            'Memperbarui status dari diagnosa sampai pengambilan' => [
                'Di detail order, pilih Perbarui Status. Unit baru berada di Menunggu Diagnosa. Saat pemeriksaan dimulai, pilih Sedang Diagnosa / Pemeriksaan, tulis temuan lalu Simpan Status.',
                'Setelah penyebab ditemukan, rincikan biaya dan pilih Tunggu Konfirmasi Biaya. Hubungi pelanggan dengan rincian jasa, suku cadang dan estimasi waktu. Catat persetujuannya sebelum bekerja.',
                'Pilih Dalam Pengerjaan Servis ketika perbaikan dimulai. Jika komponen belum tersedia, pilih Menunggu Sparepart. Perbarui kembali status saat pekerjaan dilanjutkan.',
                'Pilih Pengujian Fungsi (QC). Uji keluhan awal dan fungsi yang terdampak. Contohnya, setelah mengganti layar, periksa sentuhan di seluruh sisi, kecerahan dan kamera depan.',
                'Jika pengujian berhasil, pilih Siap Diambil Pelanggan dan hubungi pelanggan. Periksa pembayaran, serahkan unit beserta kelengkapannya, lalu pilih Selesai & Unit Diambil.',
                'Jika servis gagal, pilih Tidak Bisa Diperbaiki. Jika pelanggan membatalkan, pilih Dibatalkan Pelanggan. Catat alasannya dan periksa kembali komponen, biaya serta DP sebelum mengembalikan unit.',
                'Untuk memperbaiki status yang keliru, pilih tahap yang benar. Saat mundur atau membuka kembali order, isi alasan minimal 3 karakter lalu Simpan Status.',
            ],
            'Menambahkan biaya jasa dan sparepart' => [
                'Buka Rincian Biaya lalu pilih Tambah Biaya. Pada tab Layanan, pilih jasa dari katalog atau gunakan Input Manual untuk pekerjaan khusus. Periksa nominal lalu pilih Simpan Biaya.',
                'Untuk komponen, pilih Tambah Biaya lalu Produk. Cari barang, periksa tipe dan Jumlah Pakai, lalu simpan. Produk harus tersedia di inventaris. Stok berkurang saat produk ditambahkan ke order.',
                'Periksa subtotal layanan dan sparepart. Jika salah memilih produk dan rincian masih dapat diubah, hapus baris yang salah agar stok dikembalikan, lalu tambahkan barang yang benar. Hindari pengurangan kedua melalui Atur Stok.',
                'Bandingkan Total Biaya Servis dengan estimasi yang disetujui. Bila ada tambahan pekerjaan, konfirmasikan selisihnya kepada pelanggan sebelum melanjutkan.',
            ],
            'Mencatat DP, cicilan, pelunasan dan koreksi pembayaran' => [
                'Buka Riwayat Pembayaran. DP yang dimasukkan saat membuat order sudah tercatat. Cocokkan Pembayaran Diterima dan Sisa Tagihan sebelum menambah transaksi.',
                'Contoh penggantian layar dengan jasa Rp100.000 dan komponen Rp350.000 menghasilkan total Rp450.000. Jika DP Rp150.000 sudah tercatat, masukkan Rp300.000 saat pelunasan.',
                'Pilih Catat Pembayaran. Isi nominal yang benar-benar diterima, pilih metode pembayaran dan beri keterangan seperti Cicilan atau Pelunasan Servis. Bila perlu, unggah bukti JPG, PNG atau WebP hingga 5 MB per gambar.',
                'Simpan dan periksa riwayat. Untuk cicilan, ulangi saat uang berikutnya diterima. Saat lunas, pastikan sisa tagihan nol dan cek kembalian bila ada.',
                'Jika ada kesalahan, cari transaksi berdasarkan waktu dan nominal. Gunakan Edit untuk koreksi atau Batalkan untuk transaksi yang keliru, lalu isi alasan. Periksa kembali saldo sebelum mencatat pengganti.',
            ],
            'Mengirim tracking, tagihan WhatsApp dan mencetak nota' => [
                'Buka Tracking Pelanggan untuk memperoleh tautan pelacakan order. Gunakan Kirim WA dan periksa nomor tujuan serta isi pesan sebelum mengirim. Bagikan tautan hanya kepada pelanggan terkait.',
                'Gunakan Kirim Tagihan setelah rincian biaya dan DP sesuai. Pastikan angka pada pesan sama dengan Sisa Tagihan.',
                'Pilih Tanda Terima sebagai bukti penitipan unit. Jika Cetak Nota belum tersedia karena rincian kosong, tambahkan minimal satu layanan atau produk yang benar-benar digunakan.',
                'Pilih Cetak Nota, tinjau rincian dan masa garansi, lalu pilih printer atau Save as PDF pada dialog cetak. Saat penyerahan, cocokkan nomor order dan kelengkapan dengan tanda terima.',
            ],
        ]],
        'operasional' => ['store', 'Operasional toko', [
            'Dashboard dan rutinitas harian' => [
                'Awali hari di Dashboard untuk melihat ringkasan servis. Buka antrean dan prioritaskan unit yang menunggu konfirmasi, sparepart atau pengambilan.',
                'Teknisi dapat membuka Lihat Tugas Servis jika tersedia. Periksa keluhan dan foto kondisi awal sebelum mulai bekerja, lalu perbarui status setiap kali tahap berubah.',
                'Sebelum tutup, cocokkan unit yang masih ada dengan order terbuka dan periksa penerimaan hari ini di Ringkasan Kas.',
            ],
            'Pelanggan dan riwayat servis' => [
                'Cari nomor WhatsApp di Pelanggan untuk menghindari data ganda. Bila belum ada, pilih Tambah Pelanggan, isi nama dan nomor HP, lengkapi alamat atau catatan, lalu Simpan Pelanggan.',
                'Pilih Detail untuk melihat Riwayat Servis. Cocokkan tanggal dan perangkat, lalu buka order terkait untuk meninjau keluhan lama atau memeriksa garansi.',
                'Gunakan Edit Pelanggan saat nomor atau alamat berubah. Periksa nomor baru sebelum mengirim pesan WhatsApp.',
            ],
            'Katalog Layanan dan kategori jasa' => [
                'Gunakan katalog untuk menyimpan tarif pekerjaan berulang. Buka Kelola Kategori untuk membuat kelompok seperti Perbaikan Layar.',
                'Pilih Tambah Layanan, isi nama pekerjaan, kategori, biaya layanan dan masa garansi dalam hari. Pilih Simpan Layanan.',
                'Saat menambah biaya order, pilih jasa ini dari katalog. Jika komponen ditagihkan terpisah, masukkan ongkos kerja saja sebagai tarif layanan agar harga komponen tidak terhitung dua kali.',
            ],
            'Manajemen Teknisi dan hak akses' => [
                'Pemilik membuka Manajemen Teknisi lalu Tambah Teknisi. Isi nama, email login, nomor WhatsApp dan kata sandi akun.',
                'Pilih Karyawan untuk gaji tetap atau Komisi untuk bagi hasil. Jika memakai komisi, pilih model dan isi nilai sesuai kesepakatan. Klik Simpan & Buat Akun.',
                'Gunakan Edit untuk meninjau Hak Akses Menu Teknisi, lalu Simpan Perubahan. Jika teknisi tidak muncul saat penugasan, periksa status Aktif dan kapasitas paket.',
                'Gunakan Reset Sandi bila teknisi kehilangan akses. Sebelum menonaktifkan akun, pindahkan order yang masih dikerjakan ke teknisi lain.',
            ],
            'Kelola Produk, stok masuk, stok keluar dan opname' => [
                'Di Kelola Produk, siapkan tipe dan kategori melalui Kelola Tipe serta Kelola Kategori. Contohnya, tipe Sparepart dan kategori Baterai.',
                'Pilih Tambah Produk. Masukkan nama lengkap beserta model yang kompatibel, SKU atau barcode, harga modal, harga jual, satuan, stok awal dan batas minimum. Aktifkan barang lalu Simpan Produk.',
                'Pilih Atur Stok saat barang datang. Gunakan Stok Masuk untuk jumlah tambahan atau Stok Keluar untuk barang keluar di luar order, misalnya barang rusak. Tulis alasan dan simpan perubahan.',
                'Untuk Stok Opname, hitung barang fisik dan masukkan jumlah akhir. Jika sistem menunjukkan 8 tetapi tersisa 6, isi 6. Gunakan angka 2 hanya bila mencatat selisih melalui Stok Keluar.',
            ],
        ]],
        'keuangan' => ['wallet', 'Keuangan dan laporan', [
            'Ringkasan Kas, Pemasukan dan Pengeluaran' => [
                'Pemilik dapat membuka Ringkasan Kas dan memilih periode. Bandingkan grafik harian dengan daftar transaksi, lalu gunakan filter kas masuk atau keluar untuk menelusuri selisih.',
                'Untuk pembayaran servis, catat dari detail order agar saldo pelanggan ikut diperbarui. Periksa daftar Pemasukan sebelum menambah transaksi manual.',
                'Untuk tambahan modal atau pendapatan lain, pilih Tambah Kas Masuk. Isi nominal, pilih sumber kas, tulis keterangan lalu Simpan Kas Masuk.',
                'Di Pengeluaran, pilih Tambah Pengeluaran. Masukkan nominal, kategori biaya, metode bayar dan keterangan yang mudah ditelusuri, misalnya “Listrik konter bulan Januari”. Pilih Simpan Biaya.',
                'Saat tutup kas, cocokkan transaksi tunai dengan uang fisik dan transfer dengan mutasi rekening. Telusuri tanggal, kategori dan petugas jika angka berbeda.',
            ],
            'Ringkasan Servis dan Kinerja Teknisi' => [
                'Buka Ringkasan Servis dan tentukan rentang tanggal. Periksa jumlah order masuk, selesai, dalam proses serta gagal atau dibatalkan. Pilih status tertentu untuk menelusuri order yang membentuk angka tersebut.',
                'Buka Kinerja Teknisi dengan periode yang sama. Bandingkan pekerjaan yang ditangani dan diselesaikan. Tinjau order tertunda sebelum membagi pekerjaan baru.',
                'Gunakan Export Excel atau Export CSV jika tersedia. Periksa filter, jenis data dan sisa kuota ekspor paket sebelum mengunduh.',
            ],
            'Valuasi Inventaris dan Arus Kas' => [
                'Gunakan Valuasi Inventaris untuk memeriksa nilai barang yang masih tersimpan. Jika angkanya janggal, cek harga modal dan jumlah stok produk terkait di Kelola Produk.',
                'Pilih Arus Kas dan atur tanggal untuk membandingkan uang masuk dan keluar. Telusuri transaksi pada periode yang sama melalui Ringkasan Kas.',
                'Omzet servis dan kas masuk bisa berbeda. Misalnya, pelanggan membayar DP hari ini dan melunasi minggu depan. Periksa tanggal setiap pembayaran pada riwayat order.',
            ],
        ]],
        'pengaturan' => ['settings', 'Pengaturan dan bantuan', [
            'Pengaturan Toko, garansi, nota dan template WhatsApp' => [
                'Pemilik membuka Pengaturan Toko lalu Profil Toko. Lengkapi nama, logo, nomor WhatsApp, email dan alamat konter. Pilih Simpan Pengaturan lalu periksa identitas pada nota.',
                'Pada Garansi, tentukan masa garansi bawaan dalam hari. Pilih Tanpa Garansi (0) bila sesuai dengan kebijakan toko. Cek masa garansi pada detail order sebelum menyerahkan unit.',
                'Buka Cetak Nota untuk menyesuaikan tampilan dokumen. Simpan perubahan lalu tinjau hasil cetak dari satu order.',
                'Di Template WA, susun pesan status dan tagihan dengan variabel yang disediakan. Baca pratinjau masing-masing lalu pilih Simpan Template WA. Ketersediaan kustomisasi mengikuti paket toko.',
                'Buka Info Tenant untuk menemukan identitas toko, status dan paket saat menghubungi dukungan.',
            ],
            'Paket Langganan, kuota dan pembayaran invoice' => [
                'Periksa paket aktif, masa uji coba atau masa berlaku dan kapasitas akun teknisi. Jika tombol tambah terkunci, cocokkan batas yang muncul dengan kebutuhan toko.',
                'Bandingkan pilihan Bulanan dan Tahunan. Pilih paket, periksa periode dan harga, lalu masukkan kode promo jika ada. Tinjau Total Pembayaran sebelum memilih Terbitkan Invoice Pembayaran.',
                'Pada riwayat tagihan, cocokkan nomor invoice dan nominal. Pilih Metode Pembayaran dan ikuti petunjuk pembayaran yang muncul.',
                'Setelah membayar, pilih Cek Status dan pastikan paket aktif sudah sesuai. Jika pembayaran belum terkonfirmasi, simpan bukti dan nomor invoice untuk dukungan sebelum mencoba membayar lagi.',
            ],
            'Notifikasi, pengingat dan Log Aktivitas' => [
                'Buka Notifikasi untuk melihat pengingat. Pilih Pindai untuk memeriksa kondisi terbaru, lalu lihat Belum Dibaca. Gunakan Buka Order atau Lihat Stok untuk menindaklanjuti pengingat.',
                'Setelah memeriksa masalah, pilih Tandai Dibaca. Gunakan Semua Riwayat untuk menemukan pengingat lama.',
                'Pemilik dapat membuka Log Aktivitas untuk menelusuri perubahan. Cari aktivitas terkait, persempit jenis aktivitas, lalu cocokkan waktu dan petugas dengan kejadian di toko.',
            ],
            'Profil, keamanan akun dan tiket bantuan' => [
                'Buka menu akun atau Kelola Profil & Kata Sandi di ponsel. Periksa nama dan email, simpan perubahan, lalu ikuti permintaan verifikasi jika muncul. Keluar dari aplikasi setelah memakai perangkat bersama.',
                'Jika menu tidak terlihat, cek peran akun. Pemilik mengelola keuangan, paket dan toko. Admin menangani operasional. Akses teknisi mengikuti izin dari pemilik. Jika tombol terkunci, periksa juga batas paket.',
                'Untuk kendala yang belum teratasi, pemilik atau admin dapat membuka Tiket Bantuan. Pilih Buat Tiket Baru, isi subjek, kategori, prioritas dan langkah yang menyebabkan masalah. Sertakan nomor order atau invoice jika relevan.',
                'Samarkan informasi pelanggan pada lampiran. Jangan kirim PIN perangkat, kata sandi atau kode verifikasi. Pilih Kirim Tiket, kemudian gunakan Lihat Percakapan untuk membaca dan membalas tanggapan.',
            ],
        ]],
    ];
@endphp

<x-layouts.app title="Panduan Penggunaan" :breadcrumbs="[['label' => 'Panduan Penggunaan']]">
    <div class="mx-auto max-w-5xl space-y-6 pb-8" x-data="{
        query: '',
        count: 0,
        filterTopics() {
            const words = this.query.trim().toLowerCase().split(/\s+/);
            let matches = 0;
            for (const chapter of this.$refs.chapters.children) {
                const before = matches;
                for (const topic of chapter.querySelectorAll('details')) {
                    const text = (chapter.querySelector('h2').textContent + ' ' + topic.textContent).toLowerCase();
                    topic.hidden = !words.every(word => text.includes(word));
                    if (!topic.hidden) matches++;
                }
                chapter.hidden = before === matches;
            }
            this.count = matches;
        }
    }" x-effect="filterTopics()">
        <header class="rounded-2xl border border-primary-100 bg-primary-50 p-5 sm:p-7">
            <div class="flex items-center gap-3">
                <i data-lucide="book-open" class="size-6 shrink-0 text-primary-600" aria-hidden="true"></i>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Panduan Penggunaan</h1>
            </div>
            <p class="mt-2 text-sm leading-6 text-slate-600">Pilih topik untuk melihat langkahnya. Menu yang tersedia mengikuti peran akun dan paket toko Anda.</p>
            <div class="relative mt-4">
                <i data-lucide="search" class="absolute left-4 top-3.5 size-5 text-slate-400" aria-hidden="true"></i>
                <input type="search" x-model="query" aria-label="Cari panduan" placeholder="Cari topik, misalnya DP, stok atau cetak nota"
                    class="h-12 w-full rounded-xl border border-slate-200 bg-white pl-12 pr-4 text-sm text-slate-900 shadow-xs focus:border-primary-500 focus:ring-2 focus:ring-primary-100">
            </div>
            <div x-cloak x-show="query.trim()" class="mt-3 flex items-center justify-between gap-3 text-sm">
                <span class="text-slate-600" role="status" x-text="count ? count + ' topik ditemukan' : 'Topik tidak ditemukan. Coba kata lain.'"></span>
                <button type="button" class="shrink-0 font-semibold text-primary-700 hover:underline" @click="query = ''">Hapus pencarian</button>
            </div>
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <nav aria-label="Daftar isi panduan" class="flex flex-wrap gap-2 lg:sticky lg:top-20 lg:flex-col">
                @foreach ($chapters as $id => [$icon, $heading])
                    <a href="#{{ $id }}" @click="query = ''" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs font-semibold text-slate-700 hover:border-primary-300 hover:text-primary-700 lg:text-sm">
                        <i data-lucide="{{ $icon }}" class="size-4 shrink-0 text-primary-600" aria-hidden="true"></i>
                        {{ $heading }}
                    </a>
                @endforeach
                @if (in_array($activeRole, ['owner', 'admin'], true))
                    <a href="{{ route('support.tickets') }}" wire:navigate class="flex items-center gap-2 px-3 py-2 text-sm font-semibold text-primary-700 hover:underline">
                        <i data-lucide="messages-square" class="size-4" aria-hidden="true"></i>
                        Tiket Bantuan
                    </a>
                @endif
            </nav>

            <div x-ref="chapters" class="min-w-0 space-y-7">
                @foreach ($chapters as $id => [$icon, $heading, $topics])
                    <section id="{{ $id }}" class="scroll-mt-20">
                        <h2 class="mb-3 text-lg font-bold text-slate-900">{{ $heading }}</h2>
                        <div class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
                            @foreach ($topics as $title => $steps)
                                <details class="group" @if ($loop->parent->first && $loop->first) open @endif>
                                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-4 text-sm font-semibold text-slate-800 hover:bg-slate-50 group-open:text-primary-700 sm:px-5 [&::-webkit-details-marker]:hidden">
                                        {{ $title }}
                                        <i data-lucide="chevron-down" class="size-4 shrink-0 transition-transform group-open:rotate-180" aria-hidden="true"></i>
                                    </summary>
                                    <ol class="list-decimal space-y-3 pb-5 pl-9 pr-4 text-sm leading-6 text-slate-600 marker:font-semibold marker:text-primary-600 sm:pl-11 sm:pr-6">
                                        @foreach ($steps as $step)
                                            <li class="pl-1">{{ $step }}</li>
                                        @endforeach
                                    </ol>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
