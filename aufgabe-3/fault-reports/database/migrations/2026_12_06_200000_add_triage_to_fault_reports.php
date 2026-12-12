<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The facility team sets the final priority and a status (finding Q2); the
 * reporter's choice is kept as reported_priority. The database accepts only
 * the known values (finding Q3). The values are written out here rather than
 * read from the PHP enums: a migration must keep meaning what it meant when it
 * ran, even if an enum changes later (review R11 of step 2a).
 */
return new class extends Migration
{
    public function up(): void
    {
        // The rename has a block of its own, so it has clearly happened before
        // the new "priority" column below takes the old name.
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->renameColumn('priority', 'reported_priority');
        });

        Schema::table('fault_reports', function (Blueprint $table) {
            // enum() adds a check constraint on Postgres. Empty until the
            // facility team sets it.
            $table->enum('priority', ['high', 'medium', 'low'])->nullable();
            $table->enum('status', ['open', 'in_progress', 'resolved'])->default('open');
        });

        // The two existing columns get the same check that enum() gives new
        // ones. Laravel can't turn an existing column into an enum column on
        // Postgres (its "alter column ... type" can't carry a check), so the
        // constraints are added in SQL. NULL passes a check, so ai_priority
        // stays optional.
        DB::statement("alter table fault_reports add constraint fault_reports_reported_priority_check check (reported_priority in ('high', 'medium', 'low'))");
        DB::statement("alter table fault_reports add constraint fault_reports_ai_priority_check check (ai_priority in ('high', 'medium', 'low'))");
    }

    public function down(): void
    {
        DB::statement('alter table fault_reports drop constraint fault_reports_ai_priority_check');
        DB::statement('alter table fault_reports drop constraint fault_reports_reported_priority_check');

        Schema::table('fault_reports', function (Blueprint $table) {
            $table->dropColumn(['priority', 'status']);
        });

        Schema::table('fault_reports', function (Blueprint $table) {
            $table->renameColumn('reported_priority', 'priority');
        });
    }
};
