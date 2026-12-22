<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                if (!Schema::hasColumn('plans', 'payment_gateway')) {
                    $table->string('payment_gateway', 20)->default('razorpay')->after('showing_plan');
                }
                if (!Schema::hasColumn('plans', 'stripe_product_id')) {
                    $table->string('stripe_product_id')->nullable()->after('razorpay_plan_id');
                }
                if (!Schema::hasColumn('plans', 'stripe_price_id')) {
                    $table->string('stripe_price_id')->nullable()->after('stripe_product_id');
                }
            });
        }

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                if (!Schema::hasColumn('plan_histories', 'payment_gateway')) {
                    $table->string('payment_gateway', 20)->default('razorpay')->after('showing_plan');
                }
                if (!Schema::hasColumn('plan_histories', 'stripe_product_id')) {
                    $table->string('stripe_product_id')->nullable()->after('razorpay_plan_id');
                }
                if (!Schema::hasColumn('plan_histories', 'stripe_price_id')) {
                    $table->string('stripe_price_id')->nullable()->after('stripe_product_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('plans')) {
            Schema::table('plans', function (Blueprint $table) {
                foreach (['payment_gateway', 'stripe_product_id', 'stripe_price_id'] as $col) {
                    if (Schema::hasColumn('plans', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('plan_histories')) {
            Schema::table('plan_histories', function (Blueprint $table) {
                foreach (['payment_gateway', 'stripe_product_id', 'stripe_price_id'] as $col) {
                    if (Schema::hasColumn('plan_histories', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
