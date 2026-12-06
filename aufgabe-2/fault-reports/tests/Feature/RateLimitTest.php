<?php

namespace Tests\Feature;

use App\Exceptions\AiSuggestionFailed;
use App\Exceptions\InvalidFirebaseToken;
use App\Models\FaultReport;
use App\Models\Setting;
use App\Models\User;
use App\Services\FirebaseTokenVerifier;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesClaude;
use Tests\TestCase;

/**
 * The rate limits against runaway costs (finding S2, decision 4b), with
 * Claude's API faked. Each test starts with empty counters: the tests use the
 * array cache, and every test gets a fresh app.
 */
class RateLimitTest extends TestCase
{
    use FakesClaude;
    use RefreshDatabase;

    private const REPORT = ['title' => 'Water dripping', 'location' => 'Building C, Room 2.14', 'description' => 'Water drips onto a shelf.'];

    private const SAVE_LIMIT_MESSAGE = 'You have saved many reports in a short time. Please try again later.';

    public function test_the_sixth_suggestion_within_a_minute_is_refused_without_a_call(): void
    {
        Setting::setAiEnabled(true);
        $this->fakeClaude($this->suggestions(6));
        $reporter = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        }

        // Back to the form with what was typed, like the other AI failures (decision 5b).
        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)
            ->assertRedirect(route('reports.create'))
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::LIMIT_REACHED])
            ->assertSessionHasInput('title', 'Water dripping');
        $this->assertCount(5, $this->claudeRequests);
    }

    public function test_failed_suggestions_count_too(): void
    {
        // Decision 5b: a failed call may have cost money as well.
        Setting::setAiEnabled(true);
        $this->fakeClaude(array_map(fn () => $this->claudeError(500, 'api_error'), range(1, 6)));
        $reporter = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)
                ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::TRY_AGAIN]);
        }

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::LIMIT_REACHED]);
        $this->assertCount(5, $this->claudeRequests);
    }

    public function test_a_refused_click_is_not_counted(): void
    {
        // With a daily limit of 6, a counted refusal would use up the sixth
        // call of the day.
        config(['limits.ai_suggestions_per_day' => 6]);
        Setting::setAiEnabled(true);
        $this->fakeClaude($this->suggestions(6));
        $reporter = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        }
        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::LIMIT_REACHED]);

        $this->travel(61)->seconds();

        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        $this->assertCount(6, $this->claudeRequests);
    }

    public function test_the_daily_limit_per_person_holds_for_24_hours(): void
    {
        Setting::setAiEnabled(true);
        $perMinute = config('limits.ai_suggestions_per_minute');
        $perDay = config('limits.ai_suggestions_per_day');
        $this->fakeClaude($this->suggestions($perDay + 1));
        $reporter = User::factory()->create();

        // Spread over several minutes, so only the daily limit applies.
        for ($i = 0; $i < $perDay; $i++) {
            if ($i > 0 && $i % $perMinute === 0) {
                $this->travel(61)->seconds();
            }
            $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        }

        $this->travel(61)->seconds();
        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::LIMIT_REACHED]);

        // The day starts with the first counted call, not at midnight.
        $this->travel(1)->days();
        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        $this->assertCount($perDay + 1, $this->claudeRequests);
    }

    public function test_one_persons_limit_does_not_affect_another(): void
    {
        Setting::setAiEnabled(true);
        $this->fakeClaude($this->suggestions(6));
        $first = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->actingAs($first)->post('/reports/suggest', self::REPORT);
        }

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        $this->assertCount(6, $this->claudeRequests);
    }

    public function test_the_daily_total_for_everyone_says_not_available(): void
    {
        // Lowered from 300, so two people reach it.
        config(['limits.ai_suggestions_per_day_total' => 2]);
        Setting::setAiEnabled(true);
        $this->fakeClaude($this->suggestions(3));

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)
            ->assertRedirect(route('reports.create'))
            ->assertSessionHasErrors(['suggestion' => AiSuggestionFailed::UNAVAILABLE]);
        $this->assertCount(2, $this->claudeRequests);
    }

    public function test_pending_and_rejected_accounts_do_not_use_up_the_daily_total(): void
    {
        // Review R1: they are sent to the status page before the limits are
        // counted. Otherwise four requests from them would use up a total of 2.
        config(['limits.ai_suggestions_per_day_total' => 2]);
        Setting::setAiEnabled(true);
        $this->fakeClaude($this->suggestions(1));

        foreach ([User::factory()->pending()->create(), User::factory()->rejected()->create()] as $account) {
            for ($i = 0; $i < 2; $i++) {
                $this->actingAs($account)->post('/reports/suggest', self::REPORT)
                    ->assertRedirect(route('account.status'));
            }
        }

        $this->actingAs(User::factory()->create())->post('/reports/suggest', self::REPORT)->assertSessionHasNoErrors();
        $this->assertCount(1, $this->claudeRequests);
    }

    public function test_the_eleventh_report_within_an_hour_is_refused_and_the_text_is_kept(): void
    {
        $reporter = User::factory()->create();
        $report = [...self::REPORT, 'reported_priority' => 'medium'];

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($reporter)->post('/reports', $report)->assertSessionHasNoErrors();
        }

        $this->actingAs($reporter)->post('/reports', $report)
            ->assertRedirect(route('reports.create'))
            ->assertSessionHasErrors(['save' => self::SAVE_LIMIT_MESSAGE])
            ->assertSessionHasInput('description', 'Water drips onto a shelf.')
            ->assertSessionHasInput('reported_priority', 'medium');
        $this->assertSame(10, FaultReport::count());

        // What the person sees, through another refused request (not counted
        // either). Following its redirect, because after a session assertion
        // like the ones above, a separate request in a test finds the error
        // messages empty (Session\Store::marshalErrorBag() runs twice).
        $this->actingAs($reporter)->followingRedirects()->post('/reports', $report)
            ->assertSee(self::SAVE_LIMIT_MESSAGE)
            ->assertSee('Water drips onto a shelf.');

        $this->travel(1)->hours();
        $this->actingAs($reporter)->post('/reports', $report)->assertSessionHasNoErrors();
        $this->assertSame(11, FaultReport::count());
    }

    public function test_a_report_refused_by_the_limit_keeps_its_ai_suggestion(): void
    {
        $reporter = User::factory()->create();
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'low']);
        }

        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Water is damaging the ceiling.')]);
        $this->actingAs($reporter)->post('/reports/suggest', self::REPORT);
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'high'])
            ->assertSessionHasErrors('save');

        $this->travel(1)->hours();
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'high']);

        $this->assertSame('Water is damaging the ceiling.', FaultReport::latest('id')->firstOrFail()->ai_reason);
    }

    public function test_the_21st_sign_in_from_one_address_is_refused_before_the_token_check(): void
    {
        // 20 tokens from one address and one from another reach the check;
        // the 21st from the first address doesn't.
        $this->mock(FirebaseTokenVerifier::class)
            ->shouldReceive('verify')->times(21)->andThrow(new InvalidFirebaseToken('Test token.'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.1.1.1']);
        for ($i = 0; $i < 20; $i++) {
            $this->post('/login', ['id_token' => 'bad-token'])
                ->assertSessionHasErrors(['login' => 'Sign-in failed. Please try again.']);
        }

        $this->post('/login', ['id_token' => 'bad-token'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'Too many sign-in attempts from your network. Please wait a minute and try again.']);
        // The sign-in page shows it (following the redirect; see the report test above).
        $this->followingRedirects()->post('/login', ['id_token' => 'bad-token'])
            ->assertSee('Too many sign-in attempts from your network.');

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.2.2']);
        $this->post('/login', ['id_token' => 'bad-token'])
            ->assertSessionHasErrors(['login' => 'Sign-in failed. Please try again.']);
    }

    /**
     * $count successful answers from the fake API (each one can be read once).
     *
     * @return list<Response>
     */
    private function suggestions(int $count): array
    {
        return array_map(fn () => $this->claudeSuggestion(), range(1, $count));
    }
}
