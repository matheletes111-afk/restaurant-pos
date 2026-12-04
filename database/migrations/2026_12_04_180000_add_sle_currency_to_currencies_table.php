<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('currencies')) {
            return;
        }

        $now = now();
        DB::table('currencies')->upsert([
            [
                'code'       => 'SLE',
                'name'       => 'Sierra Leonean Leone',
                'symbol'     => 'Le',
                'is_active'  => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ], ['code'], ['name', 'symbol', 'is_active', 'updated_at']);
    }

    public function down()
    {
        if (Schema::hasTable('currencies')) {
            DB::table('currencies')->where('code', 'SLE')->delete();
        }
    }
};
