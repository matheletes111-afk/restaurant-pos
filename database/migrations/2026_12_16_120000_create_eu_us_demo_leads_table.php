<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('eu_us_demo_leads', function (Blueprint $table) {
            $table->id();
            $table->string('region', 16)->default('EU/US')->index();
            $table->string('full_name');
            $table->string('restaurant_name')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('email_address')->nullable();
            $table->string('city')->nullable();
            $table->string('outlet_format')->nullable();
            $table->string('interested_plan')->nullable();
            $table->text('notes')->nullable();
            $table->string('source')->nullable();
            $table->string('status')->default('Contacted');
            $table->dateTime('followup_date')->nullable();
            $table->text('followup_notes')->nullable();
            $table->string('register_done', 10)->default('N');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('eu_us_demo_leads');
    }
};
