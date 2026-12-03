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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'client_uuid')) {
                $table->string('client_uuid', 64)->nullable()->unique()->after('order_id');
            }
            if (!Schema::hasColumn('orders', 'offline_created_at')) {
                $table->timestamp('offline_created_at')->nullable()->after('client_uuid');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'client_uuid')) {
                $table->dropUnique(['client_uuid']);
                $table->dropColumn('client_uuid');
            }
            if (Schema::hasColumn('orders', 'offline_created_at')) {
                $table->dropColumn('offline_created_at');
            }
        });
    }
};
