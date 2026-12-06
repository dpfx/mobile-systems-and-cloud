<?php

namespace Tests\Feature;

use App\Models\FaultReport;
use App\Models\User;
use App\Services\PrioritySuggester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Who may see what (finding S1, PDF Part C: "jede Person sieht nur ihre
 * eigenen Meldungen").
 */
class ReportAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/reports/create')->assertRedirect(route('login'));
        $this->get(route('reports.show', FaultReport::factory()->create()))->assertRedirect(route('login'));
    }

    public function test_pending_accounts_only_see_the_status_page(): void
    {
        $pending = User::factory()->pending()->create();

        $this->actingAs($pending)->get('/')->assertRedirect(route('account.status'));
        $this->actingAs($pending)->get('/reports/create')->assertRedirect(route('account.status'));
        $this->actingAs($pending)->get('/account/status')->assertOk()->assertSee('waiting for approval');
    }

    public function test_pending_accounts_cannot_trigger_the_paid_ai_suggestion(): void
    {
        $this->mock(PrioritySuggester::class)->shouldNotReceive('suggest');

        $this->actingAs(User::factory()->pending()->create())
            ->post('/reports/suggest', ['title' => 'Lamp', 'location' => 'A 1.01', 'description' => 'Broken.'])
            ->assertRedirect(route('account.status'));
    }

    public function test_rejected_accounts_are_told_so(): void
    {
        $rejected = User::factory()->rejected()->create();

        $this->actingAs($rejected)->get('/')->assertRedirect(route('account.status'));
        $this->actingAs($rejected)->get('/account/status')->assertOk()->assertSee('declined');
    }

    public function test_reporters_see_only_their_own_reports(): void
    {
        $reporter = User::factory()->create();
        $own = FaultReport::factory()->for($reporter)->create(['title' => 'Broken lamp in my office']);
        $other = FaultReport::factory()->create(['title' => 'Leak in another room']);

        $this->actingAs($reporter)->get('/')
            ->assertOk()
            ->assertSee('Broken lamp in my office')
            ->assertDontSee('Leak in another room')
            ->assertDontSee($other->user->email);

        $this->actingAs($reporter)->get(route('reports.show', $own))
            ->assertOk()
            ->assertDontSee('Reported by');

        // Someone else's report looks as if it didn't exist.
        $this->actingAs($reporter)->get(route('reports.show', $other))->assertNotFound();
    }

    public function test_the_facility_team_sees_all_reports_with_the_reporter(): void
    {
        $facility = User::factory()->facility()->create();
        $report = FaultReport::factory()->create(['title' => 'Leak in another room']);

        $this->actingAs($facility)->get('/')
            ->assertOk()
            ->assertSee('All reports')
            ->assertSee('Leak in another room')
            ->assertSee($report->user->email);

        $this->actingAs($facility)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Reported by')
            ->assertSee($report->user->email);
    }

    public function test_a_report_is_saved_for_the_signed_in_account_only(): void
    {
        $reporter = User::factory()->create();
        $someoneElse = User::factory()->create();

        // A forged user_id in the form must not change who the report belongs to.
        $this->actingAs($reporter)->post('/reports', [
            'title' => 'Door stuck',
            'location' => 'Building A, entrance',
            'description' => 'The front door does not open.',
            'priority' => 'medium',
            'user_id' => $someoneElse->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('fault_reports', ['title' => 'Door stuck', 'user_id' => $reporter->id]);
        $this->assertDatabaseMissing('fault_reports', ['user_id' => $someoneElse->id]);
    }
}
