@php
    $sections = [
        'Data akun dan toko' => [
            'Saat Anda mendaftar, Semapon meminta nama, alamat email, nomor WhatsApp atau telepon, dan kata sandi. Informasi ini digunakan untuk membuat akun, memeriksa akses, serta membantu pemulihan akun.',
            'Saat mengelola toko, Anda dapat menambahkan profil toko, anggota tim, layanan, persediaan, dan catatan keuangan. Semapon menggunakan data tersebut untuk menjalankan fitur yang Anda pilih dan menyusun laporan toko.',
        ],
        'Data pelanggan dan perangkat' => [
            'Toko dapat mencatat nama dan kontak pelanggan, identitas perangkat, kondisi fisik, foto, keluhan, riwayat pengerjaan, biaya, pembayaran, dan garansi. Informasi ini membantu tim toko memperbaiki perangkat dan memberi kabar kepada pelanggan.',
            'Jika akses perangkat diperlukan, toko dapat mencatat kode akses perangkat. Pelanggan sebaiknya menanyakan alasannya kepada toko dan mengganti kode setelah servis selesai. Jangan memberikan kata sandi akun pribadi atau kode transaksi perbankan.',
        ],
        'Tujuan dan dasar pemrosesan' => [
            'Kiranatech Solutions mengelola data akun dan langganan untuk menyediakan layanan yang Anda minta. Toko menentukan data pelanggan yang dibutuhkan untuk servis dan menggunakan Semapon untuk mengelola catatannya.',
            'Dasar pemrosesan bergantung pada tujuannya, termasuk pelaksanaan perjanjian, pemenuhan kewajiban hukum, atau persetujuan bila diperlukan. Persetujuan untuk satu tujuan tidak mencakup tujuan lain secara otomatis.',
        ],
        'Akses dan layanan pihak ketiga' => [
            'Anggota tim toko dapat melihat informasi sesuai hak aksesnya. Pelanggan dapat membuka pelacakan dengan nomor order atau tautan dari toko dan dapat diminta memverifikasi nomor telepon. Jaga kerahasiaan tautan dan nomor order tersebut.',
            'Jika Anda membayar langganan melalui Midtrans, rincian tagihan dan data kontak yang diperlukan diteruskan untuk memproses pembayaran. Jika Anda mengirim pesan melalui WhatsApp, nomor tujuan dan isi pesan diproses oleh WhatsApp. Periksa penerima sebelum mengirim.',
        ],
        'Cookie dan penyimpanan browser' => [
            'Semapon menggunakan cookie untuk mempertahankan sesi masuk dan melindungi pengiriman formulir. Anda dapat menghapus cookie melalui pengaturan browser, tetapi mungkin perlu masuk kembali.',
        ],
        'Penyimpanan dan penghapusan' => [
            'Jangka penyimpanan bergantung pada jenis data dan tujuan penggunaannya, seperti pengelolaan akun aktif, penyelesaian servis, masa garansi, dan kewajiban pencatatan transaksi. Sebagian catatan mungkin masih diperlukan setelah akun ditutup.',
            'Untuk mengetahui masa simpan atau meminta penghapusan catatan tertentu, sebutkan jenis data dan toko yang terkait saat menghubungi kami. Hindari mengirim salinan dokumen pribadi sebelum diminta.',
        ],
        'Hak dan permintaan Anda' => [
            'Anda dapat meminta informasi, akses, salinan, perbaikan, pembatasan pemrosesan, atau penghapusan data sesuai ketentuan yang berlaku. Jika pemrosesan didasarkan pada persetujuan, Anda dapat menarik persetujuan tersebut.',
            'Untuk data servis, hubungi toko yang menerima perangkat agar order dapat diidentifikasi. Untuk akun Semapon atau bantuan lebih lanjut, hubungi kami di bawah ini. Kami dapat meminta verifikasi identitas sebelum memberikan akses atau mengubah data.',
        ],
    ];
@endphp

<x-layouts.legal title="Kebijakan Privasi" :sections="$sections">
    Pelajari bagaimana Kiranatech Solutions dan toko pengguna Semapon mengelola data akun, transaksi, serta informasi perangkat yang diserahkan untuk servis.
</x-layouts.legal>
