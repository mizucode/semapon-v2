<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->index(['store_id', 'status', 'completed_at'], 'so_store_status_completed_idx');
            $table->index(['store_id', 'technician_id', 'status'], 'so_store_tech_status_idx');
            $table->index(['store_id', 'customer_id'], 'so_store_customer_idx');
            $table->index(['store_id', 'estimated_completion_at'], 'so_store_est_completion_idx');
        });

        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->index(['store_id', 'created_at'], 'ct_store_created_idx');
            $table->index(['store_id', 'type', 'created_at'], 'ct_store_type_created_idx');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->index(['store_id', 'purchase_date'], 'purchases_store_date_idx');
        });

        Schema::table('reminders', function (Blueprint $table) {
            $table->index(['store_id', 'type', 'is_read', 'reference_id'], 'reminders_store_type_read_ref_idx');
        });
    }

    public function down(): void
    {
        Schema::table('service_orders', function (Blueprint $table) {
            $table->dropIndex('so_store_status_completed_idx');
            $table->dropIndex('so_store_tech_status_idx');
            $table->dropIndex('so_store_customer_idx');
            $table->dropIndex('so_store_est_completion_idx');
        });

        Schema::table('cash_transactions', function (Blueprint $table) {
            $table->dropIndex('ct_store_created_idx');
            $table->dropIndex('ct_store_type_created_idx');
        });

        if (Schema::hasTable('purchases') && Schema::hasIndex('purchases', 'purchases_store_date_idx')) {
            Schema::table('purchases', function (Blueprint $table): void {
                $table->dropIndex('purchases_store_date_idx');
            });
        }

        Schema::table('reminders', function (Blueprint $table) {
            $table->dropIndex('reminders_store_type_read_ref_idx');
        });
    }
};
