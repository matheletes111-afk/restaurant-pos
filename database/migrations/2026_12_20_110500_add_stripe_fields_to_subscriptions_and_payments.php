<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('restaurant_master')) {
            Schema::table('restaurant_master', function (Blueprint $table) {
                if (!Schema::hasColumn('restaurant_master', 'stripe_customer_id')) {
                    $table->string('stripe_customer_id')->nullable()->after('region');
                }
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                if (!Schema::hasColumn('subscriptions', 'payment_gateway')) {
                    $table->string('payment_gateway', 20)->default('razorpay')->after('plan_id');
                }
                if (!Schema::hasColumn('subscriptions', 'stripe_subscription_id')) {
                    $table->string('stripe_subscription_id')->nullable()->after('razorpay_plan_id');
                }
                if (!Schema::hasColumn('subscriptions', 'stripe_customer_id')) {
                    $table->string('stripe_customer_id')->nullable()->after('stripe_subscription_id');
                }
                if (!Schema::hasColumn('subscriptions', 'stripe_price_id')) {
                    $table->string('stripe_price_id')->nullable()->after('stripe_customer_id');
                }
                if (!Schema::hasColumn('subscriptions', 'stripe_checkout_session_id')) {
                    $table->string('stripe_checkout_session_id')->nullable()->after('stripe_price_id');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'payment_gateway')) {
                    $table->string('payment_gateway', 20)->default('razorpay')->after('plan_id');
                }
                if (!Schema::hasColumn('payments', 'stripe_payment_intent_id')) {
                    $table->string('stripe_payment_intent_id')->nullable()->after('razorpay_signature');
                }
                if (!Schema::hasColumn('payments', 'stripe_invoice_id')) {
                    $table->string('stripe_invoice_id')->nullable()->after('stripe_payment_intent_id');
                }
                if (!Schema::hasColumn('payments', 'stripe_checkout_session_id')) {
                    $table->string('stripe_checkout_session_id')->nullable()->after('stripe_invoice_id');
                }
                if (!Schema::hasColumn('payments', 'stripe_response')) {
                    $table->longText('stripe_response')->nullable()->after('razorpay_response');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('restaurant_master')) {
            Schema::table('restaurant_master', function (Blueprint $table) {
                if (Schema::hasColumn('restaurant_master', 'stripe_customer_id')) {
                    $table->dropColumn('stripe_customer_id');
                }
            });
        }

        if (Schema::hasTable('subscriptions')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                foreach ([
                    'payment_gateway',
                    'stripe_subscription_id',
                    'stripe_customer_id',
                    'stripe_price_id',
                    'stripe_checkout_session_id',
                ] as $col) {
                    if (Schema::hasColumn('subscriptions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                foreach ([
                    'payment_gateway',
                    'stripe_payment_intent_id',
                    'stripe_invoice_id',
                    'stripe_checkout_session_id',
                    'stripe_response',
                ] as $col) {
                    if (Schema::hasColumn('payments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
