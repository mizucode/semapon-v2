<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ArchiveOrphanStoreDocuments extends Command
{
    protected $signature = 'semapon:archive-orphan-documents {--apply : Pindahkan kandidat ke arsip privat}';

    protected $description = 'Periksa lampiran tiket dan bukti transfer publik yang tidak dirujuk database';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $apply = (bool) $this->option('apply');
        $referenced = $orphans = $moved = $errors = 0;
        foreach (['ticket-attachments' => ['support_ticket_messages', 'attachment_path'], 'subscription-proofs' => ['subscription_payments', 'proof_image']] as $directory => [$table, $column]) {
            if (! $public->directoryExists($directory)) {
                continue;
            }
            $this->checkedPath($public->path(''), $directory);
            foreach ($public->listContents($directory, true) as $entry) {
                if (! $entry->isFile()) {
                    continue;
                }
                $path = $entry->path();
                if (DB::table($table)->where($column, $path)->exists()) {
                    $referenced++;

                    continue;
                }
                $orphans++;
                $archive = 'orphan-store-documents/'.$path;
                $this->line($path);
                if (! $apply) {
                    continue;
                }
                try {
                    $source = $this->checkedPath($public->path(''), $path);
                    $destination = $this->checkedPath($private->path(''), $archive);
                    if (! is_file($source)) {
                        throw new RuntimeException('Berkas sumber tidak tersedia.');
                    }
                    $private->makeDirectory(dirname($archive));
                    if (! is_file($destination) && ! @link($source, $destination)) {
                        throw new RuntimeException('Gagal membuat arsip tanpa menimpa tujuan. Kedua disk harus mendukung hard link pada volume yang sama.');
                    }
                    $digest = hash_file('sha256', $source);
                    if ($digest === false || $digest !== hash_file('sha256', $destination)) {
                        throw new RuntimeException('Isi arsip berbeda dari sumber.');
                    }
                    if (! $public->delete($path)) {
                        throw new RuntimeException('Gagal menghapus salinan publik.');
                    }
                    $moved++;
                } catch (RuntimeException $exception) {
                    $this->error($exception->getMessage());
                    $errors++;
                }
            }
        }
        $this->info("Dirujuk: {$referenced}, tanpa referensi: {$orphans}, dipindahkan: {$moved}, gagal: {$errors}.");

        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function checkedPath(string $root, string $relative): string
    {
        $path = rtrim($root, '/'.DIRECTORY_SEPARATOR);
        foreach (explode('/', $relative) as $part) {
            if (in_array($part, ['', '.', '..'], true) || str_contains($part, chr(92))) {
                throw new RuntimeException('Lokasi berkas tidak valid.');
            }
            $path .= DIRECTORY_SEPARATOR.$part;
            if (is_link($path) || (file_exists($path) && realpath($path) !== realpath(dirname($path)).DIRECTORY_SEPARATOR.$part)) {
                throw new RuntimeException('Tautan filesystem dilewati.');
            }
        }

        return $path;
    }
}
