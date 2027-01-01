@php
    $sections = [
        'Ruang lingkup layanan' => [
            'Semapon membantu toko mencatat order, membagi tugas teknisi, mengelola suku cadang, menerbitkan nota, dan memantau pembayaran. Pelanggan dapat melihat perkembangan servis melalui halaman pelacakan.',
            'Toko yang menerima perangkat menangani pemeriksaan, estimasi biaya, perbaikan, dan garansi. Hubungi toko tersebut jika ada pertanyaan tentang kondisi perangkat atau hasil servis.',
        ],
        'Akun dan akses toko' => [
            'Gunakan nama dan kontak yang benar. Jika Anda mendaftarkan toko atas nama pihak lain, pastikan Anda memiliki wewenang untuk melakukannya.',
            'Jaga kerahasiaan kata sandi. Berikan akses sesuai tugas masing-masing anggota tim dan cabut akses yang tidak lagi diperlukan. Jika Anda menduga akun disalahgunakan, segera ubah kata sandi dan hubungi kami.',
        ],
        'Data dan penggunaan yang diizinkan' => [
            'Masukkan hanya data yang diperlukan untuk pekerjaan servis. Jelaskan kepada pelanggan tujuan pencatatan data dan pastikan toko memiliki dasar yang sah untuk menggunakannya. Mintalah izin sebelum mencatat kode akses perangkat.',
            'Jangan menggunakan Semapon untuk mengakses data toko lain tanpa izin, memalsukan transaksi, mengirim pesan tanpa hak, atau mengganggu layanan. Bagikan nota dan tautan pelacakan hanya kepada pihak yang berhak.',
        ],
        'Paket dan pembayaran' => [
            'Setiap paket memiliki fitur dan batas penggunaan yang berbeda. Periksa harga, periode, dan rincian tagihan sebelum mengonfirmasi pembayaran. Pembayaran langganan Semapon terpisah dari biaya servis yang dibayarkan pelanggan kepada toko.',
            'Jika pembayaran tercatat dua kali, paket belum aktif, atau Anda ingin mengajukan pembatalan atau pengembalian dana, hubungi dukungan dengan nomor tagihan dan tanggal transaksi. Penanganannya bergantung pada status transaksi dan ketentuan hukum yang berlaku.',
        ],
        'Penghentian penggunaan' => [
            'Untuk menutup akun atau menghentikan langganan, hubungi dukungan dari alamat email yang terdaftar. Sebelum menutup akun, selesaikan order yang masih berjalan dan simpan laporan yang perlu dipertahankan toko.',
            'Penutupan akun tidak dengan sendirinya menghapus kewajiban pembayaran yang telah timbul atau catatan yang wajib disimpan menurut hukum.',
        ],
        'Perubahan dan pengaduan' => [
            'Perubahan fitur atau paket dapat memerlukan pembaruan ketentuan ini. Periksa halaman ini sebelum memilih atau memperpanjang paket.',
            'Jika terjadi perselisihan, sampaikan kronologi dan nomor transaksi yang terkait agar kami dapat menelusurinya bersama Anda. Ketentuan ini tunduk pada hukum Indonesia dan tidak mengurangi hak konsumen yang dilindungi hukum.',
        ],
    ];
@endphp

<x-layouts.legal title="Syarat dan Ketentuan Layanan" :sections="$sections">
    Ketentuan ini menjelaskan hubungan antara Kiranatech Solutions sebagai penyedia Semapon dan pengguna layanan, termasuk pemilik toko dan anggota timnya.
</x-layouts.legal>
