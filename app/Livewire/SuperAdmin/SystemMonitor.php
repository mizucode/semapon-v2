<?php

namespace App\Livewire\SuperAdmin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Layout;

#[Layout('components.layouts.app')]
class SystemMonitor extends PlatformComponent
{
    public function render()
    {
        $dbStatus = 'OK';
        $dbLatencyMs = null;
        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);
        } catch (\Throwable) {
            $dbStatus = 'Error';
        }

        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;

        $storagePath = storage_path();
        $freeBytes = @disk_free_space($storagePath);
        $totalBytes = @disk_total_space($storagePath);

        $logPath = storage_path('logs/laravel.log');
        $logLines = [];
        if (is_file($logPath) && is_readable($logPath)) {
            $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            $logLines = array_slice($lines, -25);
        }

        return view('livewire.super-admin.system-monitor', [
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'environment' => app()->environment(),
            'dbDriver' => DB::getDriverName(),
            'dbStatus' => $dbStatus,
            'dbLatencyMs' => $dbLatencyMs,
            'cacheDriver' => config('cache.default'),
            'queueDriver' => config('queue.default'),
            'pendingJobs' => $pendingJobs,
            'failedJobs' => $failedJobs,
            'freeGb' => $freeBytes !== false ? round($freeBytes / 1073741824, 2) : null,
            'totalGb' => $totalBytes !== false ? round($totalBytes / 1073741824, 2) : null,
            'logLines' => $logLines,
        ])->layoutData([
            'title' => 'Monitoring Sistem',
            'breadcrumbs' => [
                ['label' => 'Super Admin', 'url' => route('superadmin.dashboard')],
                ['label' => 'Monitoring Sistem'],
            ],
        ]);
    }
}
