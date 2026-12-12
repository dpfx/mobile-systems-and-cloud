<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Firebase Authentication handles passwords now (finding S1). A user row only
 * links the Firebase account to its role and approval status.
 * Runs before the first deployment, so there are no users to migrate yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // The Firebase user ID ("sub" in the ID token), the key for every login.
            $table->string('firebase_uid')->unique();

            // enum() adds a check constraint on Postgres, so the database itself
            // refuses any other value. The values are written out here rather
            // than read from the PHP enums: a migration must keep meaning what it
            // meant when it ran, even if an enum changes later (review R11).
            $table->enum('role', ['reporter', 'facility'])->default('reporter');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Not used with Firebase: no names, no passwords, no "remember me".
            $table->dropColumn(['name', 'email_verified_at', 'password', 'remember_token']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['firebase_uid', 'role', 'status']);
            $table->string('name')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
        });
    }
};
