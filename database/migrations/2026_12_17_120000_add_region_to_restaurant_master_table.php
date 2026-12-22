<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('restaurant_master', function (Blueprint $table) {
            $table->string('region', 20)->default('IND')->after('restaurant_id_unique')->index();
        });

        DB::table('restaurant_master')
            ->whereNull('region')
            ->orWhere('region', '')
            ->update(['region' => 'IND']);
    }

    public function down()
    {
        Schema::table('restaurant_master', function (Blueprint $table) {
            $table->dropColumn('region');
        });
    }
};
