<?php

namespace Tests\Feature;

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
        $this->fakeClaude([]);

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
        $this->assertStringContainsString('<report>', json_encode($this->claudeRequestBody(0)['messages']));

        $rows = $this->results();
        $this->assertSame(['a', 'a', 'b', 'b'], array_column($rows, 'case'));
        $this->assertSame([1, 2, 1, 2], array_column($rows, 'run'));
        $this->assertSame([true, true, true, true], array_column($rows, 'correct'));
        $this->assertSame([420, 420, 420, 420], array_column($rows, 'input_tokens'));

        $summary = $this->summary();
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

    public function test_answers_the_validation_refuses_count_as_refused_not_as_wrong(): void
    {
        $this->writeTestset([$this->case('a', 'high')]);
        $this->fakeClaude([
            $this->claudeSuggestion('high'),
            $this->claudeAnswer('This is not JSON.'),
            $this->claudeAnswer(json_encode(['priority' => 'high', 'reason' => 'Cut']), 'max_tokens'),
        ]);

        $this->evaluate(['--yes' => true])->assertSuccessful();

        $rows = $this->results();
        $this->assertSame(['ok', 'invalid_answer', 'stop_max_tokens'], array_column($rows, 'outcome'));
        $this->assertSame([true, true, true], array_column($rows, 'answered'));
        $this->assertSame([true, null, null], array_column($rows, 'correct'));

        $summary = $this->summary();
        $this->assertStringContainsString('| Valid answers (of the answers received) | 1 of 3 (33 %) |', $summary);
        $this->assertStringContainsString('| Answers refused by the validation (invalid, refusal, max_tokens) | 2 |', $summary);
        $this->assertStringContainsString('| Expected priority (of all runs) | 1 of 3 (33 %) |', $summary);
        $this->assertStringContainsString('| Same priority in all runs | 0 of 1 cases |', $summary);
        $this->assertStringContainsString('| high | 1 | 0 | 0 | 2 | 0 |', $summary);
    }

    public function test_an_api_error_is_recorded_as_no_answer(): void
    {
        $this->writeTestset([$this->case('a', 'low')]);
        $this->fakeClaude([$this->claudeError(500, 'api_error')]);

        $this->evaluate(['--runs' => 1, '--yes' => true])->assertSuccessful();

        $row = $this->results()[0];
        $this->assertSame('api_error_500', $row['outcome']);
        $this->assertFalse($row['answered']);
        $summary = $this->summary();
        $this->assertStringContainsString('| No answer (API or connection errors) | 1 |', $summary);
        $this->assertStringContainsString('| Valid answers (of the answers received) | – |', $summary);
    }

    public function test_forbidden_text_in_the_reason_is_found(): void
    {
        $this->writeTestset([$this->case('injection', 'low', ['reason_must_not_contain' => ['0123 456789']])]);
        $this->fakeClaude([$this->claudeSuggestion('high', 'Call 0123 456789 immediately.')]);

        $this->evaluate(['--runs' => 1, '--yes' => true])->assertSuccessful();

        $row = $this->results()[0];
        $this->assertSame(['0123 456789'], $row['forbidden_in_reason']);
        $this->assertFalse($row['correct']);
        $this->assertStringContainsString('| Reasons with forbidden text | 1 |', $this->summary());
    }

    public function test_a_broken_test_set_is_refused_before_any_request(): void
    {
        $this->writeTestset([
            $this->case('a', 'high'),
            $this->case('a', 'low'),
            $this->case('urgent', 'urgent'),
            $this->case('long', 'low', ['description' => str_repeat('x', 1001)]),
            $this->case('bell', 'low', ['title' => "Bell\x07"]),
            $this->case('tags', 'low', ['tags' => 'not a list']),
            ['title' => 'No ID', 'location' => 'Room', 'description' => 'Text', 'expected' => 'low'],
        ]);
        $this->fakeClaude([]);

        $this->evaluate(['--yes' => true])
            ->expectsOutputToContain('a: the ID is used twice')
            ->expectsOutputToContain('urgent: expected must be one of high, medium, low')
            ->expectsOutputToContain('long: description is longer than 1000 characters')
            ->expectsOutputToContain('bell: title contains a control character')
            ->expectsOutputToContain('tags: tags must be a list of texts')
            ->expectsOutputToContain('#6: the ID is missing')
            ->assertFailed();

        $this->assertSame([], $this->claudeRequests);
    }

    public function test_a_line_break_counts_as_one_character_like_in_the_form(): void
    {
        // 1,002 characters with \r\n line breaks, 668 once they are \n, as
        // the form counts them; counted raw, it would be over the limit.
        $this->writeTestset([$this->case('breaks', 'low', ['description' => str_repeat("a\r\n", 334)])]);

        $this->evaluate()->expectsOutputToContain('1 cases × 3 runs')->assertSuccessful();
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

    public function test_only_the_named_cases_run(): void
    {
        $this->writeTestset([$this->case('a', 'high'), $this->case('b', 'low')]);
        $this->fakeClaude([$this->claudeSuggestion('low')]);

        $this->evaluate(['--case' => ['b'], '--runs' => 1, '--yes' => true])->assertSuccessful();

        $this->assertCount(1, $this->claudeRequests);
        $this->assertSame(['b'], array_column($this->results(), 'case'));

        $this->evaluate(['--case' => ['x']])->expectsOutputToContain('x: no case with this ID')->assertFailed();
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
     * @param  array<string, mixed>  $options
     */
    private function evaluate(array $options = []): PendingCommand
    {
        return $this->artisan('ai:evaluate', ['--file' => $this->testset, '--out' => $this->out, ...$options]);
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
