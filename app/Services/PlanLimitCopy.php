<?php

namespace App\Services;

use App\Models\PlatformSetting;

class PlanLimitCopy
{
    public const KEY = 'plan_limit_copy';

    public const FIELDS = [
        'title' => ['Judul modal', 80],
        'owner' => ['Pesan untuk pemilik toko', 400],
        'staff' => ['Pesan untuk staf dan teknisi', 400],
        'report' => ['Keterangan tambahan untuk rentang laporan', 200],
        'back' => ['Tombol kembali', 32],
        'compare' => ['Tombol perbandingan paket', 32],
        'maximum' => ['Awalan angka batas', 24],
        'days' => ['Satuan rentang laporan', 20],
        'unavailable' => ['Status fitur yang tidak tersedia', 50],
    ];

    public static function labels(): array
    {
        return [
            'orders' => 'Order per bulan',
            'technicians' => 'Teknisi aktif',
            ...PlanAccess::LIMITS,
            ...PlanAccess::FLAGS,
            'report_days' => 'Rentang laporan',
        ];
    }

    public static function defaults(): array
    {
        return [
            'title' => 'Batas paket toko',
            'owner' => 'Bandingkan paket untuk melihat pilihan fitur dan kuota yang sesuai dengan kebutuhan toko Anda.',
            'staff' => 'Hubungi pemilik toko untuk mendapatkan akses fitur atau kuota tambahan.',
            'report' => 'Periode laporan sudah disesuaikan dengan batas paket.',
            'back' => 'Kembali',
            'compare' => 'Bandingkan paket',
            'maximum' => 'Maks.',
            'days' => 'hari',
            'unavailable' => 'Belum termasuk',
            'labels' => self::labels(),
        ];
    }

    public static function current(): array
    {
        $saved = json_decode(PlatformSetting::getValue(self::KEY, '{}'), true);

        return array_replace_recursive(self::defaults(), $saved ?? []);
    }
}
