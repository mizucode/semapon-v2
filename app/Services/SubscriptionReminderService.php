<?php

namespace App\Services;

use App\Models\Reminder;
use App\Models\Store;
use App\Models\SubscriptionReminderLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionReminderService
{
    /**
     * Send H-7, H-3, and H-1 expiration reminders without duplication.
     *
     * @return array{h_7: int, h_3: int, h_1: int, total_sent: int}
     */
    public function sendDueReminders(): array
    {
        $counts = ['h_7' => 0, 'h_3' => 0, 'h_1' => 0, 'total_sent' => 0];
        $windows = [
            'h_7' => 7,
            'h_3' => 3,
            'h_1' => 1,
        ];

        $today = now()->startOfDay();
        $dates = collect($windows)->map(fn (int $days): string => $today->copy()->addDays($days)->toDateString())->values()->all();
        $stores = Store::withoutGlobalScopes()
            ->commercial()
            ->where('status', 'active')
            ->where(function ($query) use ($dates) {
                foreach ($dates as $date) {
                    $query->orWhere(function ($window) use ($date) {
                        $start = Carbon::parse($date);
                        $end = $start->copy()->addDay();
                        $window->whereRaw('COALESCE(subscription_ends_at, trial_ends_at) >= ? AND COALESCE(subscription_ends_at, trial_ends_at) < ?', [$start, $end]);
                    });
                }
            })
            ->lazyById(200);

        foreach ($stores as $store) {
            $expiry = $store->subscription_ends_at ?? $store->trial_ends_at;
            if (! $expiry) {
                continue;
            }

            $daysLeft = (int) $today->diffInDays($expiry->copy()->startOfDay(), false);

            foreach ($windows as $type => $targetDays) {
                if ($daysLeft !== $targetDays) {
                    continue;
                }

                $sent = DB::transaction(function () use ($store, $type, $targetDays, $expiry): bool {
                    $log = SubscriptionReminderLog::firstOrCreate([
                        'store_id' => $store->id,
                        'reminder_type' => $type,
                        'target_date' => $expiry->copy()->startOfDay(),
                    ], [
                        'channel' => 'in_app',
                        'sent_at' => now(),
                    ]);

                    if (! $log->wasRecentlyCreated) {
                        return false;
                    }
                    Reminder::create([
                        'store_id' => $store->id,
                        'user_id' => $store->owner_id,
                        'type' => 'subscription_due',
                        'title' => "Pengingat Masa Aktif Langganan (H-{$targetDays})",
                        'message' => "Masa aktif langganan toko '{$store->name}' akan berakhir pada {$expiry->translatedFormat('d M Y')}. Segera lakukan perpanjangan agar operasional tidak terganggu.",
                        'reference_type' => 'store',
                        'reference_id' => $store->id,
                        'is_read' => false,
                    ]);

                    return true;
                });
                if (! $sent) {
                    continue;
                }
                $counts[$type]++;
                $counts['total_sent']++;
            }
        }

        return $counts;
    }
}
