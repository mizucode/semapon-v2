<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->change();
            $table->string('plan_name_snapshot', 100)->nullable()->after('plan_id');
            $table->timestamp('due_at')->nullable()->after('paid_at');
            $table->timestamp('period_starts_at')->nullable()->after('due_at');
            $table->timestamp('period_ends_at')->nullable()->after('period_starts_at');
            $table->foreignUlid('verified_by')->nullable()->after('period_ends_at')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->text('rejected_reason')->nullable()->after('verified_at');
            $table->decimal('refunded_amount', 12, 2)->nullable()->after('rejected_reason');
            $table->text('refund_reason')->nullable()->after('refunded_amount');
            $table->string('refund_reference', 100)->nullable()->after('refund_reason');
            $table->timestamp('refunded_at')->nullable()->after('refund_reference');
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropColumn([
                'plan_name_snapshot',
                'due_at',
                'period_starts_at',
                'period_ends_at',
                'verified_by',
                'verified_at',
                'rejected_reason',
                'refunded_amount',
                'refund_reason',
                'refund_reference',
                'refunded_at',
            ]);
        });
    }
};
