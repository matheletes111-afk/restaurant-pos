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
        Schema::create('eu_us_demo_lead_interactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('eu_us_demo_lead_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->text('notes');
            $table->timestamps();

            $table->foreign('eu_us_demo_lead_id')->references('id')->on('eu_us_demo_leads')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });

        Schema::create('eu_us_demo_lead_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('eu_us_demo_lead_id');
            $table->string('task_title');
            $table->date('due_date')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->timestamps();

            $table->foreign('eu_us_demo_lead_id')->references('id')->on('eu_us_demo_leads')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('eu_us_demo_lead_tasks');
        Schema::dropIfExists('eu_us_demo_lead_interactions');
    }
};
