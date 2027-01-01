<?php

use App\Models\User;
use App\Services\ReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('semapon:scan-reminders', function (ReminderService $reminderService) {
    $this->info('Scanning all stores for overdue orders, unpicked units, and low stock products...');
    $created = $reminderService->scanAllStores();
    $this->info("Scan completed successfully. {$created} new reminder(s) generated.");
})->purpose('Scan operational data across all active stores and generate reminders');

Artisan::command('semapon:prune-pending-registrations', function (): void {
    $deleted = User::where('status', 'pending_email')
        ->whereNull('email_verified_at')
        ->where('created_at', '<=', now()->subHours(72))
        ->doesntHave('memberships')->doesntHave('ownedStores')->delete();

    $this->info("Removed {$deleted} expired pending registrations.");
})->purpose('Remove unused public registrations after 72 hours');

Schedule::command('semapon:prune-pending-registrations')->hourly()->withoutOverlapping();
Schedule::command('semapon:scan-reminders')->hourly();
Schedule::command('semapon:send-subscription-reminders')->daily()->withoutOverlapping();
Schedule::command('semapon:reconcile-midtrans')->everyFiveMinutes()->withoutOverlapping(60);
