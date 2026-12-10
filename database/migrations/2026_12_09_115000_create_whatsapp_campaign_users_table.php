<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_campaign_users')) {
            Schema::create('whatsapp_campaign_users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('restaurant_id')->index();
                $table->string('name', 255);
                $table->string('phone', 30);
                $table->string('source', 30)->default('manual');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['campaign_id', 'phone'], 'wa_campaign_user_unique_phone');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_campaign_users');
    }
};
