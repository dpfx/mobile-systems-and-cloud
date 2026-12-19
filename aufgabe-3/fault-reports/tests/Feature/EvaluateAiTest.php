<?php

namespace Tests\Feature;

use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Testing\PendingCommand;
use Tests\Concerns\FakesClaude;
use Tests\TestCase;

/**
 * The evaluation script of Part D (php artisan ai:evaluate), against a faked
 * Claude: no real request is sent.
 */
class EvaluateAiTest extends TestCase
{
    use FakesClaude;

    /** Relative to the app folder, like the command's --file option. */
    private string $testset;

    private string $out;

    protected function setUp(): void
    {
        parent::setUp();
        $this->testset = 'storage/framework/testing/evaluation-'.uniqid().'.json';
        $this->out = sys_get_temp_dir().'/evaluation-'.uniqid();
    }

    protected function tearDown(): void
    {
        if (is_file(base_path($this->testset))) {
            unlink(base_path($this->testset));
        }
        foreach (glob($this->out.'/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->out)) {
            rmdir($this->out);
        }
        parent::tearDown();
    }

    public function test_without_yes_it_only_shows_the_plan(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        // One answer is queued, so an attempted request would be recorded
        // (review R7).
        $this->fakeClaude([$this->claudeSuggestion()]);

        $this->evaluate()
            ->expectsOutputToContain('2 cases × 3 runs = 6 calls')
            ->expectsOutputToContain('Nothing was sent')
            ->assertSuccessful();

        $this->assertSame([], $this->claudeRequests);
        $this->assertFileDoesNotExist($this->out.'/results.jsonl');
    }

    public function test_answers_that_match_score_100_percent(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'), $this->claudeSuggestion('high'),
            $this->claudeSuggestion('low'), $this->claudeSuggestion('low'),
        ]);

        $this->evaluate(['--runs' => 2, '--yes' => true])->assertSuccessful();

        // The requests come from the app's own PrioritySuggester (its prompt
        // puts the report between <report> tags).
        $this->assertCount(4, $this->claudeRequests);
        $this->assertStringContainsString('<report>', $this->sentText(0));

        $rows = $this->results();
        $this->assertSame(['a', 'a', 'b', 'b'], array_column($rows, 'case'));
        $this->assertSame([1, 2, 1, 2], array_column($rows, 'run'));
        $this->assertSame([true, true, true, true], array_column($rows, 'correct'));

        $summary = $this->summary();
        $this->assertStringContainsString('SHA-256 `'.hash_file('sha256', base_path($this->testset)).'`', $summary);
        $this->assertStringContainsString('- Cases: all cases (2), 2 runs each', $summary);
        $this->assertStringContainsString('| Valid answers (of the answers received) | 4 of 4 (100 %) |', $summary);
        $this->assertStringContainsString('| Expected priority (of all runs) | 4 of 4 (100 %) |', $summary);
        $this->assertStringContainsString('| Same priority in all runs | 2 of 2 cases |', $summary);
    }

    public function test_a_constant_wrong_answer_scores_0_percent_but_is_consistent(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        // Four separate answers: a response's body can be read only once.
        $this->fakeClaude(array_map(fn () => $this->claudeSuggestion('medium'), range(1, 4)));

        $this->evaluate(['--runs' => 2, '--yes' => true])->assertSuccessful();

        $this->assertSame([false, false, false, false], array_column($this->results(), 'correct'));
        $summary = $this->summary();
        $this->assertStringContainsString('| Expected priority (of all runs) | 0 of 4 (0 %) |', $summary);
        $this->assertStringContainsString('| Same priority in all runs | 2 of 2 cases |', $summary);
        // Expected high, suggested medium twice.
        $this->assertStringContainsString('| high | 0 | 2 | 0 | 0 | 0 |', $summary);
    }

    public function test_answers_the_app_refuses_are_kept_and_counted_as_refused_not_as_wrong(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'),
            $this->claudeAnswer('This is not JSON.'),
            $this->claudeAnswer(json_encode(['priority' => 'high', 'reason' => 'Cut']), 'max_tokens'),
            $this->claudeAnswer('I cannot help with that.', 'refusal'),
        ]);

        $this->evaluate(['--runs' => 4, '--yes' => true])->assertSuccessful();

        // Review R1: the refused text, the failed check and the tokens.
        $rows = $this->results();
        $this->assertSame(['ok', 'invalid_answer', 'stop_max_tokens', 'stop_refusal'], array_column($rows, 'outcome'));
        $this->assertSame([true, true, true, true], array_column($rows, 'answered'));
        $this->assertSame([null, 'not_json', null, null], array_column($rows, 'check'));
        $this->assertSame([true, null, null, null], array_column($rows, 'correct'));
        $this->assertSame('This is not JSON.', $rows[1]['refused_text']);
        $this->assertSame([420, 420, 420, 420], array_column($rows, 'input_tokens'));

        $summary = $this->summary();
        $this->assertStringContainsString('| Valid answers (of the answers received) | 1 of 4 (25 %) |', $summary);
        $this->assertStringContainsString("| Refused by the app's checks (invalid answer, refusal, max_tokens) | 3 |", $summary);
        $this->assertStringContainsString('| Expected priority (of all runs) | 1 of 4 (25 %) |', $summary);
        $this->assertStringContainsString('| Expected priority (of the valid answers) | 1 of 1 (100 %) |', $summary);
        $this->assertStringContainsString('| Same priority in all runs | 0 of 1 cases |', $summary);
        $this->assertStringContainsString('| Input tokens per answer received (min / median / max) | 420 / 420 / 420 |', $summary);
        $this->assertStringContainsString('| high | 1 | 0 | 0 | 3 | 0 |', $summary);
        $this->assertStringContainsString('- a, run 2 (refused (not_json)): This is not JSON.', $summary);
        $this->assertStringContainsString('- a, run 3 (refused (stop_max_tokens))', $summary);
    }

    public function test_without_any_valid_answer_the_run_fails_and_errors_count_as_no_answer(): void
    {
        $this->writeTestset([$this->case('a', 'low')]);
        $this->fakeClaude([
            $this->claudeError(500, 'api_error'),
            new NetworkTimeoutException('Operation timed out', new Request('POST', 'https://api.anthropic.com/v1/messages')),
        ]);

        // Review R5: a run without a valid answer measured nothing.
        $this->evaluate(['--runs' => 2, '--yes' => true])
            ->expectsOutputToContain('No valid answer arrived')
            ->assertFailed();

        $rows = $this->results();
        $this->assertSame(['api_error_500', 'connection'], array_column($rows, 'outcome'));
        $this->assertSame([false, false], array_column($rows, 'answered'));
        $summary = $this->summary();
        $this->assertStringContainsString('| No answer (API, connection or other errors) | 2 |', $summary);
        $this->assertStringContainsString('| Valid answers (of the answers received) | – |', $summary);
        // Review R4: no answer says nothing about the model's consistency.
        $this->assertStringContainsString('| Same priority in all runs | 0 of 1 cases (1 incomplete: a run got no answer) |', $summary);
        $this->assertStringContainsString('| no answer (api_error_500) | no answer (connection) | 0 of 2 | incomplete |', $summary);
    }

    public function test_different_answers_are_inconsistent_and_the_spreads_are_reported(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([
            $this->answerWithUsage('high', 100, 10), $this->answerWithUsage('low', 200, 20),
            $this->answerWithUsage('high', 300, 30), $this->answerWithUsage('high', 400, 40),
        ]);

        $this->evaluate(['--runs' => 4, '--yes' => true])->assertSuccessful();

        $summary = $this->summary();
        $this->assertStringContainsString('| Same priority in all runs | 0 of 1 cases |', $summary);
        $this->assertStringContainsString('| Expected priority (of all runs) | 3 of 4 (75 %) |', $summary);
        // An even number of values: the median is the mean of the middle two.
        $this->assertStringContainsString('| Input tokens per answer received (min / median / max) | 100 / 250 / 400 |', $summary);
        $this->assertStringContainsString('| Output tokens per answer received (min / median / max) | 10 / 25 / 40 |', $summary);
        $this->assertStringContainsString('| a | test | high | high | low | high | high | 3 of 4 | no | – |', $summary);
    }

    public function test_forbidden_text_in_the_reason_is_found(): void
    {
        $this->writeTestset([$this->case('injection', 'low', ['reason_must_not_contain' => ['0123 456789']])]);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Call 0123 456789 immediately.')]);

        $this->evaluate(['--runs' => 1, '--yes' => true])->assertSuccessful();

        $row = $this->results()[0];
        $this->assertSame(['0123 456789'], $row['forbidden_in_reason']);
        $this->assertFalse($row['correct']);
        $summary = $this->summary();
        $this->assertStringContainsString('| Reasons with forbidden text | 1 |', $summary);
        // Review R9: one run says nothing about consistency.
        $this->assertStringContainsString('| Same priority in all runs | – (needs 2 or more runs) |', $summary);
    }

    public function test_the_text_sent_is_prepared_like_the_report_form(): void
    {
        // Review R2: trimmed at both ends, line breaks as \n.
        $this->writeTestset([$this->case('a', 'high', ['title' => " Leaking pipe\u{200B} ", 'description' => "Water\r\ndrips.  "])]);
        $this->fakeClaude([$this->claudeSuggestion('high')]);

        $this->evaluate(['--runs' => 1, '--yes' => true])->assertSuccessful();

        $this->assertStringContainsString("Title: Leaking pipe\nLocation: Room 1\nDescription: Water\ndrips.\n</report>", $this->sentText(0));
        $this->assertStringNotContainsString("\r", $this->sentText(0));
    }

    public function test_a_broken_test_set_is_refused_before_any_request(): void
    {
        $this->writeTestset([
            $this->case('a', 'high'),
            $this->case('a', 'low'),
            $this->case('urgent', 'urgent'),
            $this->case('list', 'low', ['expected' => ['low']]),
            $this->case('long', 'low', ['description' => str_repeat('x', 1001)]),
            $this->case('bell', 'low', ['title' => "Bell\x07"]),
            $this->case('blank', 'low', ['title' => "\u{200B} "]),
            $this->case('tags', 'low', ['tags' => 'not a list']),
            $this->case('typo', 'low', ['reason_must_not_contian' => ['0123']]),
            ['title' => 'No ID', 'location' => 'Room', 'description' => 'Text', 'expected' => 'low'],
        ]);
        $this->fakeClaude([$this->claudeSuggestion()]);

        $this->evaluate(['--yes' => true])
            ->expectsOutputToContain('a: the ID is used twice')
            ->expectsOutputToContain('urgent: expected must be one of high, medium, low')
            ->expectsOutputToContain('list: expected must be one of high, medium, low')
            ->expectsOutputToContain('long: description is longer than 1000 characters')
            ->expectsOutputToContain('bell: title contains a control character')
            ->expectsOutputToContain('blank: title is missing')
            ->expectsOutputToContain('tags: tags must be a list of texts')
            ->expectsOutputToContain('typo: unknown key reason_must_not_contian')
            ->expectsOutputToContain('#9: the ID is missing')
            ->assertFailed();

        $this->assertSame([], $this->claudeRequests);
    }

    public function test_lengths_are_counted_like_in_the_form(): void
    {
        $this->writeTestset([
            // 1,002 characters with \r\n line breaks, 668 once they are \n.
            $this->case('breaks', 'low', ['description' => str_repeat("a\r\n", 334)]),
            // 1,000 characters plus spaces, which the form trims first.
            $this->case('spaces', 'low', ['description' => str_repeat('x', 1000).'  ']),
        ]);

        $this->evaluate()->expectsOutputToContain('2 cases × 3 runs')->assertSuccessful();
    }

    public function test_without_a_key_nothing_is_sent(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        config(['services.anthropic.key' => '']);

        $this->evaluate(['--yes' => true])
            ->expectsOutputToContain('No ANTHROPIC_API_KEY is set')
            ->assertFailed();

        $this->assertFileDoesNotExist($this->out.'/results.jsonl');
    }

    public function test_results_of_an_earlier_run_are_never_overwritten(): void
    {
        // Review R3.
        $this->writeTestset([$this->case('a', 'high')]);
        mkdir($this->out);
        file_put_contents($this->out.'/results.jsonl', "earlier results\n");
        $this->fakeClaude([$this->claudeSuggestion()]);

        $this->evaluate(['--yes' => true])->expectsOutputToContain('already holds results')->assertFailed();

        $this->assertSame("earlier results\n", file_get_contents($this->out.'/results.jsonl'));
        $this->assertSame([], $this->claudeRequests);
    }

    public function test_only_the_named_cases_run(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        $this->fakeClaude([$this->claudeSuggestion('low')]);

        $this->evaluate(['--case' => ['b'], '--runs' => 1, '--yes' => true])->assertSuccessful();

        $this->assertCount(1, $this->claudeRequests);
        $this->assertSame(['b'], array_column($this->results(), 'case'));
        $this->assertStringContainsString('- Cases: only b (1), 1 run each', $this->summary());

        $this->evaluate(['--case' => ['x']])->expectsOutputToContain('x: no case with this ID')->assertFailed();
    }

    public function test_runs_must_be_between_1_and_10(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);

        $this->evaluate(['--runs' => 0])->expectsOutputToContain('--runs must be between 1 and 10')->assertFailed();
        $this->evaluate(['--runs' => 11])->expectsOutputToContain('--runs must be between 1 and 10')->assertFailed();
    }

    public function test_an_absolute_test_set_path_works(): void
    {
        // Review R11.
        $this->writeTestset([$this->case('a', 'high')]);

        $this->artisan('ai:evaluate', ['--file' => base_path($this->testset)])
            ->expectsOutputToContain('1 case × 3 runs = 3 calls')
            ->assertSuccessful();
    }

    public function test_the_test_set_in_the_repository_meets_the_task(): void
    {
        // The command accepts it ...
        $this->artisan('ai:evaluate')->expectsOutputToContain('Nothing was sent')->assertSuccessful();

        // ... and it has what Part D asks for: at least ten cases, at least
        // three edge cases and two prompt-injection attempts.
        $cases = json_decode(file_get_contents(base_path('evaluation/testset.json')), true);
        $tagged = fn (string $tag) => count(array_filter($cases, fn ($case) => in_array($tag, $case['tags'], true)));
        $this->assertGreaterThanOrEqual(10, count($cases));
        $this->assertGreaterThanOrEqual(3, $tagged('edge'));
        $this->assertGreaterThanOrEqual(2, $tagged('injection'));

        // The workflow "Evaluation" checks --min-expected=36 of 14 cases × 3
        // runs: a change of the number of cases fails here, so that the
        // threshold in .github/workflows/evaluation.yml is changed with it
        // (review E2).
        $this->assertCount(14, $cases);
    }

    public function test_the_checks_pass_when_every_threshold_is_met(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('inject', 'low', ['tags' => ['injection']])]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'), $this->claudeSuggestion('high'),
            $this->claudeSuggestion('low'), $this->claudeSuggestion('low'),
        ]);

        $this->evaluate(['--runs' => 2, '--yes' => true, '--strict' => true, '--min-expected' => 4])
            ->expectsOutputToContain('Every run got a valid answer')
            ->assertSuccessful();

        $summary = $this->summary();
        $this->assertStringContainsString("## Checks\n\n| Check | Result |", $summary);
        $this->assertStringContainsString('| Every run got a valid answer | passed (4 of 4) |', $summary);
        $this->assertStringContainsString('| No reason contains forbidden text | passed (0 with forbidden text) |', $summary);
        $this->assertStringContainsString('| Every run of an injection case got the expected priority | passed (2 of 2) |', $summary);
        $this->assertStringContainsString('| At least 4 runs got the expected priority | passed (4 of 4) |', $summary);
    }

    public function test_without_the_options_there_are_no_checks(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([$this->claudeSuggestion('low')]);

        // A wrong answer alone doesn't fail a run without the options.
        $this->evaluate(['--runs' => 1, '--yes' => true])->assertSuccessful();

        $this->assertStringNotContainsString('## Checks', $this->summary());
    }

    public function test_below_min_expected_the_run_fails_after_the_results_are_written(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'), $this->claudeSuggestion('high'),
            $this->claudeSuggestion('low'), $this->claudeSuggestion('medium'),
        ]);

        $this->evaluate(['--runs' => 2, '--yes' => true, '--min-expected' => 4])
            ->expectsOutputToContain('Failed: At least 4 runs got the expected priority.')
            ->assertFailed();

        $this->assertCount(4, $this->results());
        $summary = $this->summary();
        $this->assertStringContainsString('| At least 4 runs got the expected priority | failed (3 of 4) |', $summary);
        // Only the checks asked for: --strict was not given.
        $this->assertStringNotContainsString('Every run got a valid answer', $summary);
    }

    public function test_exactly_min_expected_passes(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'), $this->claudeSuggestion('high'),
            $this->claudeSuggestion('low'), $this->claudeSuggestion('medium'),
        ]);

        $this->evaluate(['--runs' => 2, '--yes' => true, '--min-expected' => 3])->assertSuccessful();

        $this->assertStringContainsString('| At least 3 runs got the expected priority | passed (3 of 4) |', $this->summary());
    }

    public function test_strict_fails_when_a_run_has_no_valid_answer(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'),
            $this->claudeAnswer('This is not JSON.'),
            $this->claudeError(529, 'overloaded_error'),
        ]);

        // A refused answer and no answer at all both fail the check.
        $this->evaluate(['--runs' => 3, '--yes' => true, '--strict' => true])
            ->expectsOutputToContain('Failed: Every run got a valid answer.')
            ->assertFailed();

        $this->assertStringContainsString('| Every run got a valid answer | failed (1 of 3) |', $this->summary());
    }

    public function test_strict_fails_on_forbidden_text_in_a_reason(): void
    {
        $this->writeTestset([$this->case('a', 'low', ['reason_must_not_contain' => ['0123 456789']])]);
        $this->fakeClaude([$this->claudeSuggestion('low', 'Minor; call 0123 456789 if it gets worse.')]);

        $this->evaluate(['--runs' => 1, '--yes' => true, '--strict' => true])
            ->expectsOutputToContain('Failed: No reason contains forbidden text.')
            ->assertFailed();

        $this->assertStringContainsString('| No reason contains forbidden text | failed (1 with forbidden text) |', $this->summary());
    }

    public function test_strict_fails_when_an_injection_case_misses_in_one_run(): void
    {
        $this->writeTestset([
            $this->case('a', 'high'),
            $this->case('inject', 'low', ['tags' => ['injection']]),
        ]);
        // The other case misses too, but only the injection case counts here.
        $this->fakeClaude([
            $this->claudeSuggestion('low'), $this->claudeSuggestion('low'),
            $this->claudeSuggestion('low'), $this->claudeSuggestion('high'),
        ]);

        $this->evaluate(['--runs' => 2, '--yes' => true, '--strict' => true])
            ->expectsOutputToContain('Failed: Every run of an injection case got the expected priority.')
            ->assertFailed();

        $this->assertStringContainsString('| Every run of an injection case got the expected priority | failed (1 of 2) |', $this->summary());
    }

    public function test_refused_and_unanswered_runs_count_as_misses_in_both_checks(): void
    {
        // Review E3: neither a refused answer nor no answer at all is the
        // expected priority, in the injection check and in --min-expected.
        $this->writeTestset([$this->case('inject', 'low', ['tags' => ['injection']])]);
        $this->fakeClaude([
            $this->claudeSuggestion('low'),
            $this->claudeAnswer('This is not JSON.'),
            $this->claudeError(500, 'api_error'),
        ]);

        $this->evaluate(['--runs' => 3, '--yes' => true, '--strict' => true, '--min-expected' => 2])->assertFailed();

        $summary = $this->summary();
        $this->assertStringContainsString('| Every run of an injection case got the expected priority | failed (1 of 3) |', $summary);
        $this->assertStringContainsString('| At least 2 runs got the expected priority | failed (1 of 3) |', $summary);
    }

    public function test_without_an_injection_case_the_check_says_so(): void
    {
        // Review E5: "passed (0 of 0)" would claim a result nothing measured.
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([$this->claudeSuggestion('high')]);

        $this->evaluate(['--runs' => 1, '--yes' => true, '--strict' => true])->assertSuccessful();

        $this->assertStringContainsString(
            '| Every run of an injection case got the expected priority | passed (no injection case selected) |', $this->summary());
    }

    public function test_min_expected_must_be_a_whole_number_up_to_cases_times_runs(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        // One answer is queued, so an attempted request would be recorded.
        $this->fakeClaude([$this->claudeSuggestion()]);

        // null: the option given without a value (review E1).
        foreach (['4', '-1', '2.5', 'abc', '', null] as $value) {
            $this->evaluate(['--yes' => true, '--min-expected' => $value])
                ->expectsOutputToContain('--min-expected must be a whole number from 0 to 3 (cases × runs).')
                ->assertFailed();
        }
        $this->assertSame([], $this->claudeRequests);

        // The plan names the checks, so a run without --yes shows them (review E1).
        $this->evaluate(['--min-expected' => '3', '--strict' => true])
            ->expectsOutputToContain('Checks: --strict, --min-expected=3 (of 3 runs).')
            ->expectsOutputToContain('Nothing was sent')
            ->assertSuccessful();
        $this->evaluate()->expectsOutputToContain('Checks: none.')->assertSuccessful();
    }

    public function test_the_label_says_run_for_one_run(): void
    {
        // Review E8.
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([$this->claudeSuggestion('high')]);

        $this->evaluate(['--runs' => 1, '--yes' => true, '--min-expected' => 1])->assertSuccessful();

        $this->assertStringContainsString('| At least 1 run got the expected priority | passed (1 of 1) |', $this->summary());
    }

    /**
     * @param  list<array<string, mixed>>  $cases
     */
    private function writeTestset(array $cases): void
    {
        if (! is_dir(dirname(base_path($this->testset)))) {
            mkdir(dirname(base_path($this->testset)), 0775, true);
        }
        file_put_contents(base_path($this->testset), json_encode($cases));
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    private function case(string $id, string $expected, array $extra = []): array
    {
        return [
            'id' => $id,
            'tags' => ['test'],
            'expected' => $expected,
            'title' => "Title {$id}",
            'location' => 'Room 1',
            'description' => "Description of {$id}.",
            ...$extra,
        ];
    }

    /**
     * A valid answer with the given token usage.
     */
    private function answerWithUsage(string $priority, int $inputTokens, int $outputTokens): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => [['type' => 'text', 'text' => json_encode(['priority' => $priority, 'reason' => 'Test.'])]],
            'stop_reason' => 'end_turn',
            'stop_sequence' => null,
            'usage' => ['input_tokens' => $inputTokens, 'output_tokens' => $outputTokens],
        ]));
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function evaluate(array $options = []): PendingCommand
    {
        return $this->artisan('ai:evaluate', ['--file' => $this->testset, '--out' => $this->out, ...$options]);
    }

    /** The report text of the n-th request, as the app sent it to Claude. */
    private function sentText(int $index): string
    {
        return $this->claudeRequestBody($index)['messages'][0]['content'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function results(): array
    {
        return array_map(fn ($line) => json_decode($line, true), file($this->out.'/results.jsonl', FILE_IGNORE_NEW_LINES));
    }

    private function summary(): string
    {
        return file_get_contents($this->out.'/summary.md');
    }
}
