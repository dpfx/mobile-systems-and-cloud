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

    public function test_the_order_of_the_list_has_an_index(): void
    {
        $this->assertTrue(Schema::hasIndex('fault_reports', ['created_at', 'id']));
    }
}
