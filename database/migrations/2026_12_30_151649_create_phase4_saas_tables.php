<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 120);
            $table->string('discount_type', 20)->default('percent'); // percent | fixed
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('max_discount', 12, 2)->nullable();
            $table->integer('bonus_trial_days')->default(0);
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->string('target_plan_slug', 64)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('promo_redemptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('promo_id')->constrained('promos')->cascadeOnDelete();
            $table->foreignUlid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignUlid('invoice_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->timestamp('redeemed_at');
            $table->timestamps();

            $table->index(['promo_id', 'store_id']);
        });

        Schema::create('subscription_reminder_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('reminder_type', 16); // h_7, h_3, h_1
            $table->date('target_date');
            $table->string('channel', 32)->default('in_app');
            $table->timestamp('sent_at');
            $table->timestamps();

            $table->unique(['store_id', 'reminder_type', 'target_date'], 'sub_reminder_unique');
        });

        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->foreignUlid('promo_id')->nullable()->after('plan_name_snapshot')->constrained('promos')->nullOnDelete();
            $table->decimal('discount_amount', 12, 2)->default(0)->after('amount');
            $table->string('gateway_name', 40)->nullable()->after('payment_method');
            $table->string('gateway_reference', 120)->nullable()->unique()->after('gateway_name');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropForeign(['promo_id']);
            $table->dropUnique(['gateway_reference']);
            $table->dropColumn(['promo_id', 'discount_amount', 'gateway_name', 'gateway_reference']);
        });

        Schema::dropIfExists('subscription_reminder_logs');
        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('promos');
    }
};
