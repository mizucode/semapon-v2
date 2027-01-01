<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->string('payment_method', 40)->default('midtrans')->change();
            $table->text('snap_token')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table): void {
            $table->dropColumn('snap_token');
            $table->string('payment_method', 40)->default('transfer')->change();
        });
    }
};
