<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Invented accounts for tests and the local seeder. Their Firebase IDs are
 * random, so they can't sign in.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * An approved reporter, the account most tests need.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'firebase_uid' => Str::random(28),
            'email' => fake()->unique()->safeEmail(),
            'role' => UserRole::Reporter,
            'status' => UserStatus::Approved,
            'email_verified' => true,
        ];
    }

    public function unverified(): static
    {
        return $this->state(['email_verified' => false]);
    }

    public function facility(): static
    {
        return $this->state(['role' => UserRole::Facility]);
    }

    public function pending(): static
    {
        return $this->state(['status' => UserStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(['status' => UserStatus::Rejected]);
    }
}
