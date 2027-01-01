<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        foreach ([
            ['support_ticket_messages', 'attachment_path', 'ticket-attachments/'],
            ['subscription_payments', 'proof_image', 'subscription-proofs/'],
        ] as [$table, $column, $prefix]) {
            foreach (DB::table($table)->whereNotNull($column)->select('id', $column)->lazyById() as $record) {
                $path = $record->{$column};
                if (! str_starts_with($path, $prefix) || str_contains($path, '..') || str_contains($path, chr(92))) {
                    throw new RuntimeException("Lokasi berkas tidak sesuai untuk {$table} {$record->id}.");
                }
                if (! $public->exists($path)) {
                    continue;
                }
                if (! $private->exists($path)) {
                    $private->makeDirectory(dirname($path));
                    if (! rename($public->path($path), $private->path($path))) {
                        throw new RuntimeException("Gagal memindahkan berkas {$record->id}.");
                    }
                } elseif ($private->checksum($path) !== $public->checksum($path) || ! $public->delete($path)) {
                    throw new RuntimeException("Konflik berkas untuk {$record->id}.");
                }
            }
        }
    }

    public function down(): void
    {
        // Rolling back schema changes must never publish private customer documents.
    }
};
