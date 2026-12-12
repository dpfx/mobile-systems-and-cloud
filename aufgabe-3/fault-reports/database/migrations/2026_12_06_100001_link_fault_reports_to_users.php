<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every report belongs to the account that created it, so each person sees only
 * their own reports (finding S1). The report no longer stores a name and email
 * typed into the form; the facility team sees the account's email instead.
 * Runs before the first deployment, so there are no reports to migrate yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            // Indexed, because the list of a reporter's own reports filters on it.
            // restrictOnDelete: an account that still has reports can't be deleted.
            $table->foreignId('user_id')->index()->constrained()->restrictOnDelete();

            $table->dropColumn(['reporter_name', 'reporter_email']);
        });
    }

    public function down(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->string('reporter_name')->nullable();
            $table->string('reporter_email')->nullable();
        });
    }
};
