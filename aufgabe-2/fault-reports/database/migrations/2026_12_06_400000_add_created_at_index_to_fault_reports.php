<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The report list is sorted by created_at, newest first, with the ID deciding
 * between equal times, and shown one page at a time (finding A5). An index in
 * the same order lets the database read a page without sorting every report.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->index(['created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('fault_reports', function (Blueprint $table) {
            $table->dropIndex(['created_at', 'id']);
        });
    }
};
