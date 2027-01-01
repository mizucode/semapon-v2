<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class MigrateOrderDocuments extends Command
{
    protected $signature = 'semapon:migrate-order-documents {--apply : Salin dan verifikasi dokumen privat} {--retire-public : Hapus hanya salinan publik yang telah diverifikasi}';

    protected $description = 'Periksa atau pindahkan foto servis dan bukti pembayaran ke penyimpanan privat';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $retire = $this->option('retire-public');
        if ($retire && ! $this->option('apply')) {
            $this->error('Gunakan --apply untuk memverifikasi dokumen sebelum memindahkan berkas.');

            return self::FAILURE;
        }

        $found = $verified = $failed = 0;
        foreach (['orders', 'payments'] as $folder) {
            foreach ($public->listContents($folder, true) as $entry) {
                if (! $entry->isFile()) {
                    continue;
                }

                $path = $entry->path();
                $found++;
                try {
                    if (! preg_match('~^(orders|payments)/[a-zA-Z0-9_-]+/[a-zA-Z0-9_-]+\.(webp|png|jpe?g|gif|avif)$~iD', $path)) {
                        throw new RuntimeException('Format lokasi tidak dikenal.');
                    }
                    $source = $public->path($path);
                    if (is_link($source) || realpath($source) !== realpath($public->path('')).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path)) {
                        throw new RuntimeException('Sumber tidak valid.');
                    }
                    if (! $this->option('apply')) {
                        continue;
                    }

                    $private->makeDirectory(dirname($path));
                    $target = $private->path($path);
                    if (is_link($target) || realpath(dirname($target)) !== realpath($private->path('')).DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, dirname($path))) {
                        throw new RuntimeException('Tujuan tidak valid.');
                    }

                    if (! file_exists($target)) {
                        $out = fopen($target, 'xb');
                        if (! $out) {
                            throw new RuntimeException('Gagal membuat salinan.');
                        }
                        try {
                            $in = $public->readStream($path);
                            stream_copy_to_stream($in, $out);
                            fclose($in);
                        } finally {
                            fclose($out);
                        }
                    }

                    $digest = hash_file('sha256', $source);
                    if (! $digest || $digest !== hash_file('sha256', $target)) {
                        throw new RuntimeException('Isi berbeda. Sumber dipertahankan.');
                    }
                    if ($retire && ! $public->delete($path)) {
                        throw new RuntimeException('Salinan publik belum dipindahkan.');
                    }
                    $verified++;
                } catch (Throwable $error) {
                    $failed++;
                    $this->error($path.' — '.$error->getMessage());
                }
            }
        }
        $this->info("Ditemukan {$found}, terverifikasi {$verified}, gagal {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
