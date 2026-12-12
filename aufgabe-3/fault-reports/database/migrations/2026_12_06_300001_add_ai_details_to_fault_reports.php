<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which model and prompt version made a report's AI suggestion, and how many
 * tokens it used (finding K4), so later changes of model or prompt can be told
 * apart and costs traced. Empty for reports without a suggestion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->string('ai_model')->nullable();
            $table->string('ai_prompt_version')->nullable();
            $table->unsignedInteger('ai_input_tokens')->nullable();
            $table->unsignedInteger('ai_output_tokens')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->dropColumn(['ai_model', 'ai_prompt_version', 'ai_input_tokens', 'ai_output_tokens']);
        });
    }
};
