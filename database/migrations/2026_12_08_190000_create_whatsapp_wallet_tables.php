<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_settings')) {
            Schema::create('whatsapp_settings', function (Blueprint $table) {
                $table->id();
                $table->decimal('per_sms_rate', 10, 4)->default(0.5000);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            DB::table('whatsapp_settings')->insert([
                'per_sms_rate' => 0.5000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (!Schema::hasTable('whatsapp_wallets')) {
            Schema::create('whatsapp_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('restaurant_id')->unique();
                $table->decimal('balance', 12, 2)->default(0.00);
                $table->decimal('total_credited', 12, 2)->default(0.00);
                $table->decimal('total_debited', 12, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('whatsapp_wallet_transactions')) {
            Schema::create('whatsapp_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('restaurant_id')->index();
                $table->unsignedBigInteger('wallet_id')->index();
                $table->enum('type', ['credit', 'debit'])->index();
                $table->decimal('amount', 12, 2);
                $table->decimal('rate_applied', 10, 4)->nullable();
                $table->decimal('balance_before', 12, 2);
                $table->decimal('balance_after', 12, 2);
                $table->string('reference_type', 50)->nullable()->index();
                $table->string('reference_id', 120)->nullable()->index();
                $table->string('description', 255)->nullable();
                $table->json('meta')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_wallet_transactions');
        Schema::dropIfExists('whatsapp_wallets');
        Schema::dropIfExists('whatsapp_settings');
    }
};
