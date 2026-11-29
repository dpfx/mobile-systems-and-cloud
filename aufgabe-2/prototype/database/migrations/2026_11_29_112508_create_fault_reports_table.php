<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('fault_reports', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('location');
            $table->text('description');
            $table->string('reporter_name');
            $table->string('reporter_email');

            // The priority the reporter finally chose: high, medium or low.
            $table->string('priority');

            // What Claude suggested. Empty if the reporter saved without asking.
            $table->string('ai_priority')->nullable();
            $table->text('ai_reason')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fault_reports');
    }
};
