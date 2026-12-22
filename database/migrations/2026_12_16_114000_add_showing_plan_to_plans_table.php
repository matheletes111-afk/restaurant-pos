<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (!Schema::hasColumn('plans', 'showing_plan')) {
                $table->string('showing_plan', 10)->default('IND')->after('plan_type');
            }
        });

        DB::table('plans')->whereNull('showing_plan')->orWhere('showing_plan', '')->update(['showing_plan' => 'IND']);

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                if (!Schema::hasColumn('plan_histories', 'showing_plan')) {
                    $table->string('showing_plan', 10)->default('IND')->after('plan_type');
                }
            });

            DB::table('plan_histories')->whereNull('showing_plan')->orWhere('showing_plan', '')->update(['showing_plan' => 'IND']);
        }
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            if (Schema::hasColumn('plans', 'showing_plan')) {
                $table->dropColumn('showing_plan');
            }
        });

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                if (Schema::hasColumn('plan_histories', 'showing_plan')) {
                    $table->dropColumn('showing_plan');
                }
            });
        }
    }
};
