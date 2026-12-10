<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'max_staff_count')) {
                $table->integer('max_staff_count')->nullable()->default(null)->after('total_number_of_outlets');
            }
            if (!Schema::hasColumn('plans', 'hrm_management_checkbox')) {
                $table->char('hrm_management_checkbox', 1)->default('Y')->after('bar_management_checkbox');
            }
        });

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                if (!Schema::hasColumn('plan_histories', 'max_staff_count')) {
                    $table->integer('max_staff_count')->nullable()->default(null)->after('total_number_of_outlets');
                }
                if (!Schema::hasColumn('plan_histories', 'hrm_management_checkbox')) {
                    $table->char('hrm_management_checkbox', 1)->default('Y')->after('bar_management_checkbox');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            foreach (['max_staff_count', 'hrm_management_checkbox'] as $col) {
                if (Schema::hasColumn('plans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                foreach (['max_staff_count', 'hrm_management_checkbox'] as $col) {
                    if (Schema::hasColumn('plan_histories', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
