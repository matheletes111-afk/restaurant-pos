<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            if (!Schema::hasColumn('subscriptions', 'has_gst')) {
                $table->boolean('has_gst')->default(false)->after('auto_renew');
            }
            if (!Schema::hasColumn('subscriptions', 'billing_company_name')) {
                $table->string('billing_company_name', 255)->nullable()->after('has_gst');
            }
            if (!Schema::hasColumn('subscriptions', 'billing_company_details')) {
                $table->text('billing_company_details')->nullable()->after('billing_company_name');
            }
            if (!Schema::hasColumn('subscriptions', 'billing_gst_number')) {
                $table->string('billing_gst_number', 50)->nullable()->after('billing_company_details');
            }
        });
    }

    public function down()
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            foreach (['billing_gst_number', 'billing_company_details', 'billing_company_name', 'has_gst'] as $col) {
                if (Schema::hasColumn('subscriptions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
