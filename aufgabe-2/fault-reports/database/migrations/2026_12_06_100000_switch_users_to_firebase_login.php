<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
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
            // refuses any other value.
            $table->enum('role', array_column(UserRole::cases(), 'value'))
                ->default(UserRole::Reporter->value);
            $table->enum('status', array_column(UserStatus::cases(), 'value'))
                ->default(UserStatus::Pending->value);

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
