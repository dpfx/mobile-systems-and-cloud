<?php

namespace Tests\Feature;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * The report list, one page at a time (finding A5). Who sees which reports is
 * tested in ReportAccessTest.
 */
class ReportListTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_shows_one_page_at_a_time_newest_first(): void
    {
        $perPage = (new FaultReport)->getPerPage();
        $reporter = User::factory()->create();

        // One report more than fits on a page; "Report 00" is the oldest.
        foreach (range(0, $perPage) as $number) {
            FaultReport::factory()->for($reporter)->create([
                'title' => sprintf('Report %02d', $number),
                'created_at' => now()->subMinutes($perPage - $number),
            ]);
        }
        $newest = sprintf('Report %02d', $perPage);

        $this->actingAs($reporter)->get('/')
            ->assertSeeInOrder([$newest, 'Report 01'])
            ->assertDontSee('Report 00')
            ->assertSee(route('reports.index', ['page' => 2]), false);

        $this->actingAs($reporter)->get('/?page=2')
            ->assertSee('Report 00')
            ->assertDontSee($newest);
    }

    public function test_a_reporter_sees_only_their_own_reports_on_every_page(): void
    {
        $perPage = (new FaultReport)->getPerPage();
        $reporter = User::factory()->create();
        FaultReport::factory()->for($reporter)->create(['title' => 'Own oldest report', 'created_at' => now()->subDay()]);
        FaultReport::factory()->for($reporter)->count($perPage)->create(['title' => 'Own report']);
        FaultReport::factory()->for(User::factory()->create())->count($perPage + 1)->create(['title' => 'Someone else']);

        $this->actingAs($reporter)->get('/')
            ->assertDontSee('Own oldest report')
            ->assertDontSee('Someone else');

        $this->actingAs($reporter)->get('/?page=2')
            ->assertSee('Own oldest report')
            ->assertDontSee('Someone else');
    }

    public function test_the_facility_team_gets_all_reports_page_by_page_newest_first(): void
    {
        // Review R3 of step 5a: the facility list, with the reporter's email.
        $perPage = (new FaultReport)->getPerPage();
        $reporters = [
            User::factory()->create(['email' => 'first-reporter@example.com']),
            User::factory()->create(['email' => 'second-reporter@example.com']),
        ];

        // One report more than fits on a page, from both reporters; "Report 00"
        // is the oldest and comes from the first reporter.
        foreach (range(0, $perPage) as $number) {
            FaultReport::factory()->for($reporters[$number % 2])->create([
                'title' => sprintf('Report %02d', $number),
                'created_at' => now()->subMinutes($perPage - $number),
            ]);
        }
        $facility = User::factory()->facility()->create();

        $this->actingAs($facility)->get('/')
            ->assertSeeInOrder([sprintf('Report %02d', $perPage), 'Report 01'])
            ->assertDontSee('Report 00');

        $this->actingAs($facility)->get('/?page=2')
            ->assertSee('Report 00')
            ->assertSee('first-reporter@example.com');
    }

    public function test_a_page_past_the_last_one_does_not_claim_there_are_no_reports(): void
    {
        // Review R1 of step 5a: it shows the page links instead.
        $reporter = User::factory()->create();
        FaultReport::factory()->for($reporter)->count((new FaultReport)->getPerPage() + 1)->create();

        $this->actingAs($reporter)->get('/?page=999')
            ->assertOk()
            ->assertDontSee('No faults have been reported yet.')
            ->assertSee(route('reports.index', ['page' => 1]), false);
    }

    public function test_the_page_links_have_plain_labels_and_no_dark_or_focus_overrides(): void
    {
        // Review R2 of step 5a: our copy of Laravel's view
        // (resources/views/vendor/pagination/tailwind.blade.php). On the last
        // page, "previous" is a link and "next" is disabled; both have labels.
        $reporter = User::factory()->create();
        FaultReport::factory()->for($reporter)->count((new FaultReport)->getPerPage() + 1)->create();

        $this->actingAs($reporter)->get('/?page=2')
            ->assertSee('aria-label="Previous page"', false)
            ->assertSee('aria-label="Next page"', false)
            ->assertDontSee('&amp;laquo;', false)
            ->assertDontSee('focus:outline-none', false)
            ->assertDontSee('dark:', false);
    }

    public function test_the_order_of_the_list_has_an_index(): void
    {
        $this->assertTrue(Schema::hasIndex('fault_reports', ['created_at', 'id']));
    }
}
