<?php

use Database\Seeders\PlanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_exports', function (Blueprint $table): void {
            $table->foreignUlid('store_id')->constrained()->cascadeOnDelete();
            $table->string('month', 7);
            $table->unsignedInteger('used');
            $table->primary(['store_id', 'month']);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->json('additional_proofs')->nullable();
        });

        DB::transaction(function (): void {
            foreach (['starter', 'pro', 'business'] as $slug) {
                $plan = DB::table('plans')->where('slug', $slug)->first();
                if (! $plan || array_key_exists('payment_proofs', json_decode($plan->features ?? '{}', true) ?? [])) {
                    continue;
                }
                $legacy = 'legacy-'.$slug;
                DB::table('plans')->where('id', $plan->id)->update([
                    'slug' => $legacy, 'name' => $plan->name.' (lama)',
                    'archived_at' => $plan->archived_at ?? now(), 'is_active' => false,
                ]);
                DB::table('stores')->where('plan', $slug)->update(['plan' => $legacy]);
                foreach (['promos', 'platform_announcements'] as $table) {
                    DB::table($table)->where('target_plan_slug', $slug)->update(['target_plan_slug' => $legacy]);
                }
            }
            (new PlanSeeder)->run();
            $trialDays = DB::table('platform_settings')->where('key', 'default_trial_days')->value('value');
            if ($trialDays !== null) {
                DB::table('plans')->where('slug', 'pro')->update(['trial_days' => (int) $trialDays]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_exports');
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropColumn('additional_proofs');
        });
    }
};
