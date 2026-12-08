<?php

namespace Tests\Feature;

use App\Enums\Priority;
use App\Exceptions\AiSuggestionFailed;
use App\Models\FaultReport;
use App\Models\Setting;
use App\Models\User;
use App\Services\PrioritySuggester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\FakesClaude;
use Tests\TestCase;

/**
 * "Suggest priority" in the report form, from the button to the saved report
 * (Part C, step 3), with Claude's API faked.
 */
class ReportSuggestionTest extends TestCase
{
    use FakesClaude;
    use RefreshDatabase;

    private const REPORT = ['title' => 'Water dripping', 'location' => 'Building C, Room 2.14', 'description' => 'Water drips onto a shelf.'];

    public function test_while_the_ai_is_off_the_form_shows_a_note_instead_of_the_button(): void
    {
        $this->actingAs(User::factory()->create())->get('/reports/create')
            ->assertOk()
            ->assertSee('AI suggestions are switched off right now')
            ->assertDontSee('Suggest priority');
    }

    public function test_while_the_ai_is_on_the_form_shows_the_button(): void
    {
        Setting::setAiEnabled(true);

        $this->actingAs(User::factory()->create())->get('/reports/create')
            ->assertSee('Suggest priority')
            ->assertDontSee('switched off');
    }

    public function test_while_the_ai_is_off_no_request_is_sent(): void
    {
        // Decision 5c: also when someone sends the form to the URL directly.
        $this->fakeClaude([$this->claudeSuggestion()]);

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)
            ->assertRedirect(route('reports.create'))
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::UNAVAILABLE]);

        $this->assertCount(0, $this->claudeRequests);
    }

    public function test_a_suggestion_is_shown_and_saved_with_model_prompt_version_and_tokens(): void
    {
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)->assertRedirect(route('reports.create'));
        $this->actingAs($reporter)->get('/reports/create')->assertSee('Water is damaging the ceiling.');

        // The reporter keeps a different priority; the AI's stays on record.
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'medium'])->assertRedirect();

        $report = FaultReport::firstOrFail();
        $this->assertSame(Priority::Medium, $report->reported_priority);
        $this->assertSame(Priority::High, $report->ai_priority);
        $this->assertSame('Water is damaging the ceiling.', $report->ai_reason);
        // Finding K4.
        $this->assertSame('claude-haiku-5-5', $report->ai_model);
        $this->assertSame(PrioritySuggester::PROMPT_VERSION, $report->ai_prompt_version);
        $this->assertSame(420, $report->ai_input_tokens);
        $this->assertSame(85, $report->ai_output_tokens);
    }

    /** The reason, as one element marked as AI output (review R6 of the Part E code step). */
    private const MARKED_REASON = '~<p data-ai-generated="true"[^>]*>Water is damaging the ceiling\.</p>~';

    public function test_the_suggestion_is_labelled_and_marked_as_ai_output(): void
    {
        // Art. 50 AI Act (Part E, decision (b)): a label for people, a marking
        // in the page for machines.
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);

        // The label right above the priority, and the marking on the reason
        // itself (review R6 of the Part E code step).
        $page = $this->actingAs($reporter)->get('/reports/create')->getContent();
        $this->assertMatchesRegularExpression('~>AI suggestion</p>\s*<p[^>]*>\s*Suggested priority~', $page);
        $this->assertMatchesRegularExpression(self::MARKED_REASON, $page);
    }

    public function test_without_a_suggestion_there_is_no_label_and_no_marking(): void
    {
        // Review R7 of the Part E code step.
        Setting::setAiEnabled(true);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->get('/reports/create')
            ->assertDontSee('>AI suggestion</p>', false)
            ->assertDontSee('data-ai-generated', false);
        $this->actingAs($reporter)->get(route('reports.show', FaultReport::factory()->for($reporter)->create()))
            ->assertDontSee('data-ai-generated', false);
    }

    public function test_a_saved_ai_reason_is_marked_on_the_report_page(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create([
            'ai_priority' => 'high',
            'ai_reason' => 'Water is damaging the ceiling.',
            'ai_model' => 'claude-haiku-5-5',
            'ai_prompt_version' => PrioritySuggester::PROMPT_VERSION,
        ]);

        foreach ([$reporter, User::factory()->facility()->create()] as $user) {
            $this->assertMatchesRegularExpression(
                self::MARKED_REASON,
                $this->actingAs($user)->get(route('reports.show', $report))->getContent(),
            );
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function reportFields(): array
    {
        return ['title' => ['title'], 'location' => ['location'], 'description' => ['description']];
    }

    #[DataProvider('reportFields')]
    public function test_a_suggestion_for_a_different_text_is_not_saved(string $changedField): void
    {
        // Finding K2: any of the three fields was changed after the
        // suggestion (review R8).
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        $this->actingAs($reporter)->post('/reports', [
            ...self::REPORT, $changedField => 'Changed afterwards', 'reported_priority' => 'low',
        ]);

        $report = FaultReport::firstOrFail();
        $this->assertNull($report->ai_priority);
        $this->assertNull($report->ai_reason);
        $this->assertNull($report->ai_model);
    }

    public function test_a_suggestion_for_text_with_line_breaks_is_saved_with_it(): void
    {
        // Review E1 of step 4: both actions change CR LF to LF, so the
        // fingerprint made for the suggestion still matches when saving.
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $reporter = User::factory()->create();
        $report = [...self::REPORT, 'description' => "Water drips onto a shelf.\r\nThe books are wet."];

        $this->actingAs($reporter)->post('/reports/suggest', $report);
        $this->actingAs($reporter)->post('/reports', [...$report, 'reported_priority' => 'high']);

        $this->assertSame(Priority::High, FaultReport::firstOrFail()->ai_priority);
    }

    public function test_a_suggestion_survives_a_failed_save_with_the_same_text(): void
    {
        // Review R8: saving without a priority fails; the suggestion stays
        // and is saved with the next try.
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        $this->actingAs($reporter)->from('/reports/create')->post('/reports', self::REPORT)
            ->assertSessionHasErrors('reported_priority');
        $this->actingAs($reporter)->get('/reports/create')->assertSee('Water is damaging the ceiling.');
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'low']);

        $this->assertSame(Priority::High, FaultReport::firstOrFail()->ai_priority);
    }

    public function test_after_a_failed_save_with_changed_text_the_old_suggestion_is_not_shown(): void
    {
        // Review R9: the form shows only what saving would keep.
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        $this->actingAs($reporter)->from('/reports/create')
            ->post('/reports', [...self::REPORT, 'description' => 'Only a small stain.'])
            ->assertSessionHasErrors('reported_priority');

        $this->actingAs($reporter)->get('/reports/create')
            ->assertSee('Only a small stain.')
            ->assertDontSee('Water is damaging the ceiling.');
    }

    public function test_the_ai_fields_cannot_be_set_by_mass_assignment(): void
    {
        // AI-S7: only store() sets them, from the suggestion in the session.
        $aiFields = [
            'ai_priority' => 'high', 'ai_reason' => 'Forged.', 'ai_model' => 'forged-model',
            'ai_prompt_version' => '9', 'ai_input_tokens' => 1, 'ai_output_tokens' => 1,
        ];

        $report = (new FaultReport)->fill([...self::REPORT, ...$aiFields]);

        $this->assertSame('Water dripping', $report->title);
        foreach (array_keys($aiFields) as $field) {
            $this->assertNull($report->getAttribute($field), $field);
        }
    }

    public function test_an_unknown_priority_in_the_session_is_not_saved(): void
    {
        // The database would refuse it (finding Q3).
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high')]);
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        session()->put('suggestion.priority', 'urgent');
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'low'])->assertRedirect();

        $this->assertNull(FaultReport::firstOrFail()->ai_priority);
    }

    public function test_a_failed_suggestion_shows_the_message_and_keeps_what_was_typed(): void
    {
        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeError(401, 'authentication_error')]);

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)
            ->assertRedirect(route('reports.create'))
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::UNAVAILABLE])
            ->assertSessionHasInput('title', 'Water dripping');
    }

    public function test_only_the_facility_team_sees_which_model_and_prompt_made_a_suggestion(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create([
            'ai_priority' => Priority::High, 'ai_reason' => 'Water.', 'ai_model' => 'claude-haiku-5-5', 'ai_prompt_version' => '2',
        ]);

        $this->actingAs(User::factory()->facility()->create())->get(route('reports.show', $report))
            ->assertSee('claude-haiku-5-5, prompt version 2');
        $this->actingAs($reporter)->get(route('reports.show', $report))
            ->assertDontSee('claude-haiku-5-5');
    }

    public function test_a_report_without_a_suggestion_says_so_correctly(): void
    {
        // Review R9: "requested" was wrong when a suggestion was dropped.
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create();

        $this->actingAs($reporter)->get(route('reports.show', $report))
            ->assertSee('No AI suggestion was saved with this report.');
    }
}
