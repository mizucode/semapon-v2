<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->string('midtrans_status', 32)->nullable();
            $table->string('payment_review', 50)->nullable()->index();
            $table->timestamp('reconcile_at')->nullable()->index();
        });

        Schema::create('midtrans_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('payment_id')->constrained('subscription_payments')->cascadeOnDelete();
            $table->string('source', 20);
            $table->string('gateway_status', 32)->nullable();
            $table->string('previous_status', 20);
            $table->string('local_status', 20);
            $table->string('result', 50);
            $table->decimal('refund_delta', 12, 2)->default(0);
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('midtrans_events');
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->dropIndex(['payment_review']);
            $table->dropIndex(['reconcile_at']);
            $table->dropColumn(['midtrans_status', 'payment_review', 'reconcile_at']);
        });
    }
};
