<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('services', 'estimated_duration_minutes')) {
            Schema::table('services', function (Blueprint $table) {
                $table->dropColumn('estimated_duration_minutes');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('services', 'estimated_duration_minutes')) {
            Schema::table('services', function (Blueprint $table) {
                $table->unsignedInteger('estimated_duration_minutes')->default(60)->after('price');
            });
        }
    }
};
