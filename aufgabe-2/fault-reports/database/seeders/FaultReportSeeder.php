<?php

namespace Database\Seeders;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Invented sample data for local development, so the lists are not empty on
 * first start: two reporters and one facility-team member (all @example.com,
 * with random Firebase IDs, so nobody can sign in as them) and six reports,
 * three of them already triaged by the facility team. All places and AI
 * suggestions are made up.
 */
class FaultReportSeeder extends Seeder
{
    public function run(): void
    {
        $reporters = [
            User::factory()->create(['email' => 'reporter1@example.com']),
            User::factory()->create(['email' => 'reporter2@example.com']),
        ];
        User::factory()->facility()->create(['email' => 'facility1@example.com']);

        $reports = [
            [
                'title' => 'Fire door does not close',
                'location' => 'Building D, stairwell 1st floor',
                'description' => 'The fire door next to the lift stays open by about 20 cm. It looks like the closer at the top is broken.',
                'reported_priority' => 'high',
                'ai_priority' => 'high',
                'ai_reason' => 'A fire door that does not close can let smoke and fire spread, which is a safety risk.',
                'priority' => 'high',
                'status' => 'in_progress',
                'created_at' => now()->subDays(6),
            ],
            [
                'title' => 'Broken coat hook',
                'location' => 'Building A, cloakroom ground floor',
                'description' => 'One of the coat hooks has come off the wall. The screws are still lying on the floor.',
                'reported_priority' => 'low',
                'ai_priority' => null,
                'ai_reason' => null,
                'priority' => 'low',
                'status' => 'resolved',
                'created_at' => now()->subDays(5),
            ],
            [
                'title' => 'Ceiling light flickering',
                'location' => 'Building B, Room 0.08',
                'description' => 'One of the four ceiling lights flickers all the time. The other three work fine.',
                'reported_priority' => 'low',
                'ai_priority' => 'low',
                'ai_reason' => 'The room is still usable because the other lights work, so this is a minor inconvenience.',
                'created_at' => now()->subDays(3),
            ],
            [
                'title' => 'Radiator stays cold',
                'location' => 'Building B, Room 1.21',
                'description' => 'The radiator under the window has been cold since Monday, even on the highest setting. The room is at about 16 °C.',
                'reported_priority' => 'medium',
                'ai_priority' => 'high',
                'ai_reason' => 'A room at 16 °C in winter is too cold to work in for everyone who uses it.',
                'priority' => 'high',
                'status' => 'open',
                'created_at' => now()->subDays(2),
            ],
            [
                'title' => 'No Wi-Fi in lecture hall',
                'location' => 'Building A, Lecture Hall A1',
                'description' => 'Since this morning no device can connect to the campus Wi-Fi in the lecture hall. The corridor outside works.',
                'reported_priority' => 'medium',
                'ai_priority' => 'medium',
                'ai_reason' => 'Lectures can go on without Wi-Fi, but many students and the lecturer are affected.',
                'created_at' => now()->subHours(20),
            ],
            [
                'title' => 'Water dripping from the ceiling',
                'location' => 'Building C (library), Room 2.14',
                'description' => 'Water is dripping from a ceiling tile onto a bookshelf. We put a bin under it, but it is getting worse.',
                'reported_priority' => 'high',
                'ai_priority' => 'high',
                'ai_reason' => 'The leak is getting worse and can damage books, the ceiling and electrical equipment.',
                'created_at' => now()->subHours(2),
            ],
        ];

        foreach ($reports as $index => $report) {
            // The reports alternate between the two reporters. forceCreate() also
            // lets us set user_id, created_at, priority, status and the AI fields,
            // which are not in $fillable.
            FaultReport::forceCreate([...$report, 'user_id' => $reporters[$index % 2]->id]);
        }
    }
}
