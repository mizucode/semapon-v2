<?php

namespace App\Console\Commands;

use App\Services\SubscriptionReminderService;
use Illuminate\Console\Command;

class SendSubscriptionReminders extends Command
{
    protected $signature = 'semapon:send-subscription-reminders';

    protected $description = 'Kirim pengingat jatuh tempo langganan H-7, H-3, dan H-1 tanpa duplikasi';

    public function handle(SubscriptionReminderService $reminderService): int
    {
        $result = $reminderService->sendDueReminders();

        $this->info("Pengingat dikirim: {$result['total_sent']} (H-7: {$result['h_7']}, H-3: {$result['h_3']}, H-1: {$result['h_1']}).");

        return self::SUCCESS;
    }
}
