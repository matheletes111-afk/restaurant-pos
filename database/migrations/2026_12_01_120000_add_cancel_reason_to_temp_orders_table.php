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
        Schema::table('temp_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('temp_orders', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable()->after('remarks');
            }
            if (!Schema::hasColumn('temp_orders', 'cancelled_by')) {
                $table->unsignedBigInteger('cancelled_by')->nullable()->after('cancel_reason');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('temp_orders', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('temp_orders', 'cancel_reason')) {
                $cols[] = 'cancel_reason';
            }
            if (Schema::hasColumn('temp_orders', 'cancelled_by')) {
                $cols[] = 'cancelled_by';
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
