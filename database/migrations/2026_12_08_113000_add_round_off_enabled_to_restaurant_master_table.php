<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_master', function (Blueprint $table) {
            if (!Schema::hasColumn('restaurant_master', 'round_off_enabled')) {
                $table->boolean('round_off_enabled')->default(true)->after('vat_percentage');
            }
        });
    }

    public function down(): void
    {
        Schema::table('restaurant_master', function (Blueprint $table) {
            if (Schema::hasColumn('restaurant_master', 'round_off_enabled')) {
                $table->dropColumn('round_off_enabled');
            }
        });
    }
};
