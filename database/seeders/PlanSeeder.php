<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Services\PlanAccess;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['free' => [0, 1, 0], 'pro' => [59000, 3, 1], 'business' => [149000, 10, 2]] as $slug => [$price, $technicians, $sort]) {
            Plan::firstOrCreate(['slug' => $slug], [
                'name' => ucfirst($slug),
                'price_monthly' => $price,
                'price_yearly' => $price * 10,
                'max_technicians' => $technicians,
                'max_orders_monthly' => $slug === 'free' ? config('semapon.free_monthly_order_limit') : null,
                'features' => PlanAccess::defaults($slug),
                'is_recommended' => $slug === 'pro',
                'sort_order' => $sort,
                'trial_days' => $slug === 'free' ? 0 : (int) config('semapon.trial_days', 14),
            ]);
        }
    }
}
