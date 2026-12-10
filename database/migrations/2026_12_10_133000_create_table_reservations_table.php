<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('table_reservations')) {
            Schema::create('table_reservations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('restaurant_id')->index();
                $table->string('reservation_code', 30)->nullable()->unique();
                $table->string('customer_name', 255);
                $table->string('customer_phone', 30);
                $table->date('reservation_date')->index();
                $table->string('preferred_time', 10);
                $table->unsignedInteger('guest_count')->default(2);
                $table->text('special_message')->nullable();
                $table->string('status', 20)->default('Pending')->index();
                $table->unsignedBigInteger('table_id')->nullable()->index();
                $table->text('restaurant_remarks')->nullable();
                $table->unsignedBigInteger('order_id')->nullable();
                $table->timestamp('allotted_at')->nullable();
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_reservations');
    }
};
