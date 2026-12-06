<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Invented reports for tests.
 *
 * @extends Factory<FaultReport>
 */
class FaultReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(4),
            'location' => 'Building '.fake()->randomLetter().', Room '.fake()->numberBetween(1, 3).'.'.fake()->numberBetween(10, 40),
            'description' => fake()->paragraph(),
            'reported_priority' => fake()->randomElement(Priority::cases()),
        ];
    }
}
