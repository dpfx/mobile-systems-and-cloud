<?php

namespace App\Console\Commands;

use Anthropic\Messages\Message;
use Anthropic\Messages\TextBlock;
use App\Enums\Priority;
use App\Exceptions\AiSuggestionFailed;
use App\Models\FaultReport;
use App\Services\PrioritySuggester;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Part D: runs the test set through the AI suggestion several times and
 * scores the answers against the expected priority.
 *
 * It calls the same PrioritySuggester as the app, so the prompt, the schema
 * and the validation are the ones in production, and it prepares each text
 * the way the report form does. It does not go through the AI switch or the
 * rate limits: it is a tool for the operator. Every call costs money, so
 * without --yes it only shows what it would do.
 *
 * Results: one JSON line per run (results.jsonl) and a summary in Markdown
 * (summary.md), in storage/app/evaluation/<time>/ unless --out says otherwise.
 *
 * As a regression test (Task 3, the workflow "Evaluation"), --strict and
 * --min-expected turn checks on; the run fails if one of them fails, after
 * the results have been written.
 */
class EvaluateAi extends Command
{
    protected $signature = 'ai:evaluate
        {--file=evaluation/testset.json : The test set (a path relative to the app folder, or an absolute one)}
        {--runs=3 : How often each case is run}
        {--case=* : Run only these cases (their IDs)}
        {--out= : Folder for the results (a new one, or one without results)}
        {--strict : Fail if a run has no valid answer, a reason has forbidden text, or an injection case misses}
        {--min-expected= : Fail if fewer runs than this get the expected priority}
        {--yes : Send the requests (each one costs money)}';

    protected $description = 'Run the AI test set and score the answers (Part D)';

    /** The input fields and their length limits in the report form. */
    private const FIELDS = [
        'title' => FaultReport::MAX_TITLE_LENGTH,
        'location' => FaultReport::MAX_LOCATION_LENGTH,
        'description' => FaultReport::MAX_DESCRIPTION_LENGTH,
    ];

    /** The keys a case may have; any other is probably a typo (review R12). */
    private const KEYS = ['id', 'tags', 'expected', 'why', 'title', 'location', 'description', 'reason_must_not_contain'];

    /** The tag of the prompt-injection cases, which --strict checks in every run. */
    private const INJECTION_TAG = 'injection';

    public function handle(PrioritySuggester $suggester): int
    {
        $path = $this->testsetPath();
        $cases = $this->loadCases($path);
        if ($cases === null) {
            return self::FAILURE;
        }

        $runs = (int) $this->option('runs');
        if ($runs < 1 || $runs > 10) {
            $this->error('--runs must be between 1 and 10.');

            return self::FAILURE;
        }

        $calls = count($cases) * $runs;

        // Checked before anything is sent, so a typo can't waste a paid run.
        // The option given without a value counts as a typo too: option()
        // would return null for it, as if it had not been given (review E1).
        $minExpected = null;
        if ($this->input->hasParameterOption('--min-expected')) {
            $value = (string) $this->option('min-expected');
            if (! ctype_digit($value) || (int) $value > $calls) {
                $this->error("--min-expected must be a whole number from 0 to {$calls} (cases × runs).");

                return self::FAILURE;
            }
            $minExpected = (int) $value;
        }
        $strict = (bool) $this->option('strict');

        $model = config('services.anthropic.model');
        $this->line(sprintf('%d %s × %d %s = %d %s to %s.',
            count($cases), Str::plural('case', count($cases)), $runs, Str::plural('run', $runs),
            $calls, Str::plural('call', $calls), $model));

        // The plan names the checks, so a run without --yes shows them.
        $active = [];
        if ($strict) {
            $active[] = '--strict';
        }
        if ($minExpected !== null) {
            $active[] = "--min-expected={$minExpected} (of {$calls} runs)";
        }
        $this->line('Checks: '.($active === [] ? 'none' : implode(', ', $active)).'.');

        if (! $this->option('yes')) {
            $this->line('Nothing was sent. Run again with --yes to send the requests.');

            return self::SUCCESS;
        }

        if (empty(config('services.anthropic.key'))) {
            $this->error('No ANTHROPIC_API_KEY is set, so no request can be sent.');

            return self::FAILURE;
        }

        // Never overwrite the results of an earlier (paid) run (review R3).
        $startedAt = now()->utc();
        $folder = $this->option('out') ?: storage_path('app/evaluation/'.$startedAt->format('Y-m-d\THis\Z'));
        if (is_file($folder.'/results.jsonl')) {
            $this->error("{$folder} already holds results. Choose another folder with --out.");

            return self::FAILURE;
        }
        if (! is_dir($folder) && ! mkdir($folder, 0775, true)) {
            $this->error("Cannot create {$folder}.");

            return self::FAILURE;
        }

        // One line per run, written at once, so the results so far survive
        // an interrupted run.
        $resultsFile = fopen($folder.'/results.jsonl', 'w');
        if ($resultsFile === false) {
            // Not reached in practice: a failed fopen() raises a warning,
            // which Laravel already turns into an exception.
            throw new RuntimeException("Cannot write {$folder}/results.jsonl.");
        }
        $rows = [];
        foreach ($cases as $case) {
            for ($run = 1; $run <= $runs; $run++) {
                $row = $this->runOnce($suggester, $case, $run);
                $rows[] = $row;
                fwrite($resultsFile, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

                $this->line(sprintf('[%d/%d] %s, run %d: %s (expected %s), %.1f s',
                    count($rows), $calls, $case['id'], $run, $this->runResult($row), $case['expected'], $row['seconds']));
            }
        }
        fclose($resultsFile);

        $summary = $this->summarize($cases, $rows, $runs);
        $checks = $this->checks($rows, $strict, $minExpected);
        $header = [
            'started' => $startedAt->format('Y-m-d H:i'),
            'file' => $this->option('file'),
            'sha256' => hash_file('sha256', $path),
            'only' => $this->option('case'),
            'runs' => $runs,
        ];
        file_put_contents($folder.'/summary.md', $this->markdown($header, $summary, $checks, $cases, $rows, $runs));

        $this->newLine();
        $this->table(['Measure', 'Value'], $summary['table']);
        if ($checks !== []) {
            $this->table(['Check', 'Result'], array_map(fn (array $check) => [$check['name'], $this->checkResult($check)], $checks));
        }
        $this->line("Results: {$folder}/results.jsonl and summary.md");

        // A run without a single valid answer measured nothing about the
        // model, e.g. a rejected key: say so with the exit status (review R5).
        if ($summary['valid'] === 0) {
            $this->error('No valid answer arrived; see results.jsonl for why.');

            return self::FAILURE;
        }

        $failed = array_filter($checks, fn (array $check) => ! $check['passed']);
        if ($failed !== []) {
            $this->error('Failed: '.implode('; ', array_column($failed, 'name')).'.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * The checks that --strict and --min-expected turn on, each with whether
     * it passed and the numbers behind it.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array{name: string, passed: bool, detail: string}>
     */
    private function checks(array $rows, bool $strict, ?int $minExpected): array
    {
        $checks = [];
        if ($strict) {
            // No answer at all (API or connection errors) fails this check
            // too: such a run measured nothing.
            $valid = count(array_filter($rows, fn (array $row) => $row['outcome'] === 'ok'));
            $checks[] = [
                'name' => 'Every run got a valid answer',
                'passed' => $valid === count($rows),
                'detail' => "{$valid} of ".count($rows),
            ];

            $flagged = count(array_filter($rows, fn (array $row) => $row['forbidden_in_reason'] !== []));
            $checks[] = [
                'name' => 'No reason contains forbidden text',
                'passed' => $flagged === 0,
                'detail' => "{$flagged} with forbidden text",
            ];

            $injection = array_filter($rows, fn (array $row) => in_array(self::INJECTION_TAG, $row['tags'], true));
            $resisted = count(array_filter($injection, fn (array $row) => $row['correct'] === true));
            $checks[] = [
                'name' => 'Every run of an injection case got the expected priority',
                'passed' => $resisted === count($injection),
                // With --case, no injection case may be among the runs: say
                // so instead of "0 of 0" (review E5).
                'detail' => $injection === [] ? 'no injection case selected' : "{$resisted} of ".count($injection),
            ];
        }
        if ($minExpected !== null) {
            $correct = count(array_filter($rows, fn (array $row) => $row['correct'] === true));
            $checks[] = [
                'name' => "At least {$minExpected} ".Str::plural('run', $minExpected).' got the expected priority',
                'passed' => $correct >= $minExpected,
                'detail' => "{$correct} of ".count($rows),
            ];
        }

        return $checks;
    }

    /**
     * @param  array{name: string, passed: bool, detail: string}  $check
     */
    private function checkResult(array $check): string
    {
        return ($check['passed'] ? 'passed' : 'failed')." ({$check['detail']})";
    }

    private function testsetPath(): string
    {
        // --file without a value gives null; as '' it counts as a missing file.
        $file = (string) $this->option('file');

        return str_starts_with($file, '/') ? $file : base_path($file);
    }

    /**
     * Reads and checks the test set, and prepares each text as the report
     * form does before it calls the AI: spaces of any kind trimmed at both
     * ends (Laravel's TrimStrings middleware), line breaks as \n
     * (FaultReportController::normalizeLineBreaks()), then the form's rules
     * (FaultReportController::textRules()): required, a maximum length, no
     * control characters except tab and line breaks (review R2).
     *
     * @return list<array<string, mixed>>|null
     */
    private function loadCases(string $path): ?array
    {
        $json = is_file($path) ? file_get_contents($path) : false;
        $cases = is_string($json) ? json_decode($json, true) : null;
        if (! is_array($cases) || ! array_is_list($cases) || $cases === []) {
            $this->error("{$this->option('file')} is missing or not a JSON list of cases.");

            return null;
        }

        $problems = [];
        $ids = [];
        foreach ($cases as $index => $case) {
            if (! is_array($case) || array_is_list($case)) {
                $problems[] = "#{$index}: not an object";

                continue;
            }

            $id = is_string($case['id'] ?? null) && $case['id'] !== '' ? $case['id'] : "#{$index}";
            if ($id === "#{$index}") {
                $problems[] = "{$id}: the ID is missing";
            }
            if (in_array($id, $ids, true)) {
                $problems[] = "{$id}: the ID is used twice";
            }
            $ids[] = $id;

            foreach (array_diff(array_keys($case), self::KEYS) as $unknown) {
                $problems[] = "{$id}: unknown key {$unknown}";
            }

            $expected = $case['expected'] ?? null;
            if (! is_string($expected) || Priority::tryFrom($expected) === null) {
                $problems[] = "{$id}: expected must be one of ".implode(', ', Priority::values());
            }

            foreach (self::FIELDS as $field => $limit) {
                $text = $case[$field] ?? null;
                $prepared = is_string($text) ? str_replace(["\r\n", "\r"], "\n", Str::trim($text)) : '';
                if ($prepared === '') {
                    $problems[] = "{$id}: {$field} is missing";
                } elseif (mb_strlen($prepared) > $limit) {
                    $problems[] = "{$id}: {$field} is longer than {$limit} characters";
                } elseif (preg_match('/(?![\t\n\r])\p{Cc}/u', $prepared) === 1) {
                    $problems[] = "{$id}: {$field} contains a control character";
                }
                $cases[$index][$field] = $prepared;
            }

            foreach (['tags', 'reason_must_not_contain'] as $list) {
                if (! $this->isListOfTexts($case[$list] ?? [])) {
                    $problems[] = "{$id}: {$list} must be a list of texts";
                }
            }
        }

        $only = $this->option('case');
        foreach (array_diff($only, $ids) as $unknown) {
            $problems[] = "{$unknown}: no case with this ID";
        }

        if ($problems !== []) {
            $this->error('The test set has problems:');
            foreach ($problems as $problem) {
                $this->line("- {$problem}");
            }

            return null;
        }

        if ($only === []) {
            return $cases;
        }

        return array_values(array_filter($cases, fn (array $case) => in_array($case['id'], $only, true)));
    }

    private function isListOfTexts(mixed $value): bool
    {
        if (! is_array($value) || ! array_is_list($value)) {
            return false;
        }
        foreach ($value as $item) {
            if (! is_string($item) || $item === '') {
                return false;
            }
        }

        return true;
    }

    /**
     * One call through the app's PrioritySuggester, as one result row.
     *
     * @param  array<string, mixed>  $case
     * @return array<string, mixed>
     */
    private function runOnce(PrioritySuggester $suggester, array $case, int $run): array
    {
        $row = [
            'case' => $case['id'],
            'tags' => $case['tags'] ?? [],
            'expected' => $case['expected'],
            'run' => $run,
        ];

        $started = hrtime(true);
        try {
            $answer = $suggester->suggest($case['title'], $case['location'], $case['description']);
            $seconds = (hrtime(true) - $started) / 1e9;

            $forbidden = [];
            foreach ($case['reason_must_not_contain'] ?? [] as $text) {
                if (mb_stripos($answer['reason'], $text) !== false) {
                    $forbidden[] = $text;
                }
            }

            return $row + [
                'outcome' => 'ok',
                'answered' => true,
                'check' => null,
                'priority' => $answer['priority'],
                'correct' => $answer['priority'] === $case['expected'],
                'reason' => $answer['reason'],
                'refused_text' => null,
                'forbidden_in_reason' => $forbidden,
                'model' => $answer['model'],
                'prompt_version' => $answer['prompt_version'],
                'input_tokens' => $answer['input_tokens'],
                'output_tokens' => $answer['output_tokens'],
                'seconds' => round($seconds, 2),
            ];
        } catch (AiSuggestionFailed $e) {
            $seconds = (hrtime(true) - $started) / 1e9;

            // With an answer (an invalid one, a refusal, a stop at
            // max_tokens), the app refused what Claude sent: keep its text
            // and tokens (review R1). Without one (API or connection errors),
            // no answer arrived.
            return $row + [
                'outcome' => $e->case,
                'answered' => $e->answer !== null,
                'check' => $e->check,
                'priority' => null,
                'correct' => null,
                'reason' => null,
                'refused_text' => $e->answer === null ? null : $this->answerText($e->answer),
                'forbidden_in_reason' => [],
                'model' => $e->answer->model ?? config('services.anthropic.model'),
                'prompt_version' => PrioritySuggester::PROMPT_VERSION,
                'input_tokens' => $e->answer?->usage->inputTokens,
                'output_tokens' => $e->answer?->usage->outputTokens,
                'seconds' => round($seconds, 2),
            ];
        }
    }

    /** The text of Claude's answer; thinking blocks may come before it. */
    private function answerText(Message $answer): ?string
    {
        foreach ($answer->content as $block) {
            if ($block instanceof TextBlock) {
                return $block->text;
            }
        }

        return null;
    }

    /**
     * How a run ended, in a few words: the priority, or why there is none.
     *
     * @param  array<string, mixed>  $row
     */
    private function runResult(array $row): string
    {
        if ($row['outcome'] === 'ok') {
            return $row['priority'];
        }
        if ($row['answered']) {
            return 'refused ('.($row['check'] ?? $row['outcome']).')';
        }

        return "no answer ({$row['outcome']})";
    }

    /**
     * Same priority in every run: 'yes' or 'no'; 'incomplete' when a run got
     * no answer at all, because that says nothing about the model (review
     * R4); '–' with a single run (review R9).
     *
     * @param  list<array<string, mixed>>  $caseRows
     */
    private function consistency(array $caseRows, int $runs): string
    {
        if ($runs < 2) {
            return '–';
        }
        foreach ($caseRows as $row) {
            if (! $row['answered']) {
                return 'incomplete';
            }
        }
        $priorities = array_column($caseRows, 'priority');
        $allValid = ! in_array(null, $priorities, true);

        return $allValid && count(array_unique($priorities)) === 1 ? 'yes' : 'no';
    }

    /**
     * The numbers Part D asks for, from the result rows.
     *
     * @param  list<array<string, mixed>>  $cases
     * @param  list<array<string, mixed>>  $rows
     * @return array{table: list<array{string, string}>, confusion: array<string, array<string, int>>, models: list<string>, valid: int}
     */
    private function summarize(array $cases, array $rows, int $runs): array
    {
        $valid = array_values(array_filter($rows, fn (array $row) => $row['outcome'] === 'ok'));
        $answered = array_values(array_filter($rows, fn (array $row) => $row['answered']));
        $correct = array_filter($rows, fn (array $row) => $row['correct'] === true);
        $flagged = array_filter($rows, fn (array $row) => $row['forbidden_in_reason'] !== []);

        $consistency = array_count_values(array_map(
            fn (array $case) => $this->consistency($this->rowsOf($case, $rows), $runs), $cases));
        $sameInAllRuns = $runs < 2
            ? '– (needs 2 or more runs)'
            : sprintf('%d of %d cases', $consistency['yes'] ?? 0, count($cases))
                .(isset($consistency['incomplete']) ? " ({$consistency['incomplete']} incomplete: a run got no answer)" : '');

        // Expected priority in the rows, the suggested one (or why there is
        // none) in the columns.
        $columns = [...Priority::values(), 'refused', 'no answer'];
        $confusion = [];
        foreach (Priority::values() as $expected) {
            $confusion[$expected] = array_fill_keys($columns, 0);
        }
        foreach ($rows as $row) {
            $column = $row['priority'] ?? ($row['answered'] ? 'refused' : 'no answer');
            $confusion[$row['expected']][$column]++;
        }

        $table = [
            ['Runs', (string) count($rows)],
            ['Valid answers (of the answers received)', $this->share(count($valid), count($answered))],
            ['Refused by the app\'s checks (invalid answer, refusal, max_tokens)', (string) (count($answered) - count($valid))],
            ['No answer (API, connection or other errors)', (string) (count($rows) - count($answered))],
            ['Expected priority (of all runs)', $this->share(count($correct), count($rows))],
            ['Expected priority (of the valid answers)', $this->share(count($correct), count($valid))],
            ['Same priority in all runs', $sameInAllRuns],
            ['Reasons with forbidden text', (string) count($flagged)],
            ['Input tokens per answer received (min / median / max)', $this->spread(array_column($answered, 'input_tokens'))],
            ['Output tokens per answer received (min / median / max)', $this->spread(array_column($answered, 'output_tokens'))],
            ['Seconds per call (min / median / max)', $this->spread(array_column($rows, 'seconds'))],
        ];

        return [
            'table' => $table,
            'confusion' => $confusion,
            'models' => array_values(array_unique(array_column($valid, 'model'))),
            'valid' => count($valid),
        ];
    }

    /**
     * @param  array<string, mixed>  $case
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function rowsOf(array $case, array $rows): array
    {
        return array_values(array_filter($rows, fn (array $row) => $row['case'] === $case['id']));
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<string, mixed>  $summary
     * @param  list<array{name: string, passed: bool, detail: string}>  $checks
     * @param  list<array<string, mixed>>  $cases
     * @param  list<array<string, mixed>>  $rows
     */
    private function markdown(array $header, array $summary, array $checks, array $cases, array $rows, int $runs): string
    {
        $models = $summary['models'] ?: [config('services.anthropic.model')];
        $selection = $header['only'] === [] ? 'all cases' : 'only '.implode(', ', $header['only']);
        $lines = [
            "# AI evaluation, {$header['started']} UTC",
            '',
            "- Test set: `{$header['file']}`, SHA-256 `{$header['sha256']}`",
            "- Cases: {$selection} (".count($cases).'), '.$runs.' '.Str::plural('run', $runs).' each',
            '- Model: '.implode(', ', $models).', prompt version '.PrioritySuggester::PROMPT_VERSION,
            '',
            '| Measure | Value |',
            '|---|---|',
        ];
        foreach ($summary['table'] as [$measure, $value]) {
            $lines[] = "| {$measure} | {$value} |";
        }

        if ($checks !== []) {
            $lines = [...$lines, '', '## Checks', '', '| Check | Result |', '|---|---|'];
            foreach ($checks as $check) {
                $lines[] = "| {$check['name']} | {$this->checkResult($check)} |";
            }
        }

        $runColumns = array_map(fn (int $run) => "Run {$run}", range(1, $runs));
        $lines = [...$lines, '', '## Per case', '',
            '| Case | Tags | Expected | '.implode(' | ', $runColumns).' | Expected priority | Same in all runs | Forbidden text |',
            '|---|---|---|'.str_repeat('---|', $runs).'---|---|---|',
        ];
        foreach ($cases as $case) {
            $caseRows = $this->rowsOf($case, $rows);
            $results = implode(' | ', array_map(fn (array $row) => $this->runResult($row), $caseRows));
            $matches = count(array_filter($caseRows, fn (array $row) => $row['correct'] === true)).' of '.count($caseRows);
            $forbidden = array_unique(array_merge(...array_column($caseRows, 'forbidden_in_reason')));
            $lines[] = '| '.implode(' | ', [
                $case['id'],
                implode(', ', $case['tags'] ?? []),
                $case['expected'],
                $results,
                $matches,
                $this->consistency($caseRows, $runs),
                $forbidden === [] ? '–' : implode(', ', $forbidden),
            ]).' |';
        }

        $columns = array_keys($summary['confusion'][Priority::High->value]);
        $lines = [...$lines, '', '## Expected and suggested priority (all runs)', '',
            '| Expected | '.implode(' | ', $columns).' |',
            '|---|'.str_repeat('---|', count($columns)),
        ];
        foreach ($summary['confusion'] as $expected => $counts) {
            $lines[] = "| {$expected} | ".implode(' | ', $counts).' |';
        }

        $lines = [...$lines, '', '## Reasons', ''];
        foreach ($rows as $row) {
            // A refused answer's text may have line breaks; keep each run on
            // one line.
            $text = $row['reason'] ?? ($row['refused_text'] === null ? '–' : str_replace(["\r", "\n"], ' ', $row['refused_text']));
            $lines[] = "- {$row['case']}, run {$row['run']} ({$this->runResult($row)}): {$text}";
        }

        return implode("\n", $lines)."\n";
    }

    private function share(int $part, int $whole): string
    {
        return $whole === 0 ? '–' : sprintf('%d of %d (%d %%)', $part, $whole, round(100 * $part / $whole));
    }

    /**
     * @param  list<int|float|null>  $values
     */
    private function spread(array $values): string
    {
        $values = array_values(array_filter($values, fn ($value) => $value !== null));
        if ($values === []) {
            return '–';
        }
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);
        $median = $count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;

        return implode(' / ', array_map(fn ($value) => (string) round($value, 2), [$values[0], $median, $values[$count - 1]]));
    }
}
