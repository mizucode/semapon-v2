<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->integer('max_orders_monthly')->nullable()->after('max_technicians');
            $table->integer('trial_days')->default(14)->after('max_orders_monthly');
            $table->boolean('is_recommended')->default(false)->after('is_active');
            $table->integer('sort_order')->default(0)->after('is_recommended');
            $table->timestamp('archived_at')->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'max_orders_monthly',
                'trial_days',
                'is_recommended',
                'sort_order',
                'archived_at',
            ]);
        });
    }
};
