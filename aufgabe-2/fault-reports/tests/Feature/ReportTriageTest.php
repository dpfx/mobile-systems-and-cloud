<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Enums\ReportStatus;
use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The facility team sets the final priority and the status (finding Q2); the
 * priorities and the status take only known values (finding Q3).
 */
class ReportTriageTest extends TestCase
{
    use RefreshDatabase;

    private const REPORT = ['title' => 'Lamp broken', 'location' => 'Building A, Room 1.01', 'description' => 'It flickers.'];

    public function test_a_new_report_is_open_and_keeps_the_reporters_priority(): void
    {
        $this->actingAs(User::factory()->create())
            ->post('/reports', [...self::REPORT, 'reported_priority' => 'high'])
            ->assertRedirect();

        $report = FaultReport::firstOrFail();
        $this->assertSame(Priority::High, $report->reported_priority);
        $this->assertNull($report->priority);
        $this->assertSame(ReportStatus::Open, $report->status);
    }

    public function test_a_reporter_cannot_set_the_final_priority_or_the_status_when_saving(): void
    {
        // Review R6: extra form fields are ignored; they are neither validated
        // nor fillable (finding Q2).
        $this->actingAs(User::factory()->create())
            ->post('/reports', [...self::REPORT, 'reported_priority' => 'low', 'priority' => 'high', 'status' => 'resolved'])
            ->assertRedirect();

        $report = FaultReport::firstOrFail();
        $this->assertNull($report->priority);
        $this->assertSame(ReportStatus::Open, $report->status);
    }

    public function test_a_valid_ai_suggestion_is_saved_with_the_report(): void
    {
        $this->actingAs(User::factory()->create())
            ->withSession(['suggestion' => ['priority' => 'medium', 'reason' => 'Only one lamp is affected.']])
            ->post('/reports', [...self::REPORT, 'reported_priority' => 'low'])
            ->assertRedirect();

        $report = FaultReport::firstOrFail();
        $this->assertSame(Priority::Medium, $report->ai_priority);
        $this->assertSame('Only one lamp is affected.', $report->ai_reason);
    }

    public function test_an_ai_suggestion_with_an_unknown_priority_is_not_saved(): void
    {
        // The database would refuse it (finding Q3); step 3 checks the AI's
        // answer in full.
        $this->actingAs(User::factory()->create())
            ->withSession(['suggestion' => ['priority' => 'urgent', 'reason' => 'Made up.']])
            ->post('/reports', [...self::REPORT, 'reported_priority' => 'low'])
            ->assertRedirect();

        $report = FaultReport::firstOrFail();
        $this->assertNull($report->ai_priority);
        $this->assertNull($report->ai_reason);
    }

    public function test_the_reporter_sees_the_status_and_both_priorities_but_no_form(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create(['reported_priority' => Priority::Low]);

        // Labels and values in page order (review R5).
        $this->actingAs($reporter)->get(route('reports.show', $report))
            ->assertOk()
            ->assertSeeInOrder(['Open', 'Priority (facility team)', 'Not set yet', 'Reported priority', 'Low'])
            ->assertDontSee('Save priority and status');
    }

    public function test_the_facility_team_sets_the_priority_and_the_status(): void
    {
        Log::spy();
        $facility = User::factory()->facility()->create();
        $report = FaultReport::factory()->create(['reported_priority' => Priority::Low]);

        $this->actingAs($facility)->get(route('reports.show', $report))->assertSee('Save priority and status');

        $this->actingAs($facility)
            ->patch(route('reports.update', $report), ['priority' => 'high', 'status' => 'in_progress'])
            ->assertRedirect(route('reports.show', $report))
            ->assertSessionHas('status', 'Priority and status saved.');

        $report->refresh();
        $this->assertSame(Priority::High, $report->priority);
        $this->assertSame(ReportStatus::InProgress, $report->status);
        $this->assertSame(Priority::Low, $report->reported_priority);

        // One log line with IDs and values only: no report text, no email.
        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'Report triaged'
            && $context === ['report_id' => $report->id, 'priority' => 'high', 'status' => 'in_progress', 'by_user_id' => $facility->id]);
    }

    public function test_a_reporter_cannot_triage_their_own_report(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create();

        $this->actingAs($reporter)
            ->patch(route('reports.update', $report), ['priority' => 'high', 'status' => 'resolved'])
            ->assertForbidden();

        $report->refresh();
        $this->assertNull($report->priority);
        $this->assertSame(ReportStatus::Open, $report->status);
    }

    public function test_someone_elses_report_is_not_found_when_triaging_either(): void
    {
        $report = FaultReport::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('reports.update', $report), ['priority' => 'high', 'status' => 'resolved'])
            ->assertNotFound();
    }

    public function test_a_pending_facility_account_cannot_triage(): void
    {
        $report = FaultReport::factory()->create();

        $this->actingAs(User::factory()->facility()->pending()->create())
            ->patch(route('reports.update', $report), ['priority' => 'high', 'status' => 'resolved'])
            ->assertRedirect(route('account.status'));

        $this->assertNull($report->fresh()->priority);
    }

    public function test_unknown_values_are_refused_by_the_validation(): void
    {
        $report = FaultReport::factory()->create();

        $this->actingAs(User::factory()->facility()->create())
            ->from(route('reports.show', $report))
            ->patch(route('reports.update', $report), ['priority' => 'urgent', 'status' => 'closed'])
            ->assertSessionHasErrors(['priority', 'status']);

        $this->assertNull($report->fresh()->priority);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function priorityAndStatusColumns(): array
    {
        return [
            'reported priority' => ['reported_priority'],
            'AI priority' => ['ai_priority'],
            'final priority' => ['priority'],
            'status' => ['status'],
        ];
    }

    #[DataProvider('priorityAndStatusColumns')]
    public function test_the_database_refuses_unknown_values(string $column): void
    {
        // Finding Q3: even a write that skips the app's checks can't store an
        // unknown value, so reading reports never fails on one.
        $report = FaultReport::factory()->create();

        // The message names the column's own constraint, so a misspelled
        // column (also a QueryException) doesn't pass (review R5).
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage("violates check constraint \"fault_reports_{$column}_check\"");
        DB::table('fault_reports')->where('id', $report->id)->update([$column => 'urgent']);
    }

    public function test_the_list_shows_the_final_priority_or_else_the_reported_one(): void
    {
        $reporter = User::factory()->create();
        FaultReport::factory()->for($reporter)->create([
            'title' => 'Leaking tap', 'reported_priority' => Priority::Low, 'created_at' => now()->subHour(),
        ]);
        FaultReport::factory()->for($reporter)->create([
            'title' => 'Fire door', 'reported_priority' => Priority::Low,
            'priority' => Priority::High, 'status' => ReportStatus::Resolved,
        ]);

        // Newest first.
        $this->actingAs($reporter)->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Fire door', 'High', 'Resolved', 'Leaking tap', 'Reported', 'Low', 'Open']);
    }

    public function test_a_triaged_report_shows_only_the_final_priority_in_the_list(): void
    {
        // Review R5: the reported priority appears only while none is set.
        $reporter = User::factory()->create();
        FaultReport::factory()->for($reporter)->create([
            'title' => 'Fire door', 'reported_priority' => Priority::Low,
            'priority' => Priority::High, 'status' => ReportStatus::InProgress,
        ]);

        $this->actingAs($reporter)->get('/')
            ->assertSeeInOrder(['Fire door', 'High', 'In progress'])
            ->assertDontSee('Reported')
            ->assertDontSee('Low');
    }

    public function test_the_priority_badge_copes_with_a_missing_or_unknown_value(): void
    {
        // A set but unknown value is "Unknown", not "Not set yet" (review R4).
        $this->blade('<x-priority-badge :priority="$value" />', ['value' => Priority::High])->assertSee('High');
        $this->blade('<x-priority-badge :priority="$value" />', ['value' => null])->assertSee('Not set yet');
        $this->blade('<x-priority-badge :priority="$value" />', ['value' => 'urgent'])->assertSee('Unknown');
    }
}
