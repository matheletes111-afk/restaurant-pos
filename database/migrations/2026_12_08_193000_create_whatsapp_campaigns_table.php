<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_campaigns')) {
            Schema::create('whatsapp_campaigns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('restaurant_id')->index();
                $table->string('campaign_name', 255);
                $table->text('message_content')->nullable();
                $table->unsignedInteger('message_count');
                $table->decimal('rate_applied', 10, 4);
                $table->decimal('total_cost', 12, 2);
                $table->string('status', 30)->default('created');
                $table->unsignedBigInteger('wallet_transaction_id')->nullable()->index();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_campaigns');
    }
};
