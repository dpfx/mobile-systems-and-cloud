<?php

namespace App\Console\Commands;

use App\Enums\Priority;
use App\Exceptions\AiSuggestionFailed;
use App\Models\FaultReport;
use App\Services\PrioritySuggester;
use Illuminate\Console\Command;

/**
 * Part D: runs the test set through the AI suggestion several times and
 * scores the answers against the expected priority.
 *
 * It calls the same PrioritySuggester as the app, so the prompt, the schema
 * and the validation are the ones in production. It does not go through the
 * AI switch or the rate limits: it is a tool for the operator. Every call
 * costs money, so without --yes it only shows what it would do.
 *
 * Results: one JSON line per run (results.jsonl) and a summary in Markdown
 * (summary.md), in storage/app/evaluation/<time>/ unless --out says otherwise.
 */
class EvaluateAi extends Command
{
    protected $signature = 'ai:evaluate
        {--file=evaluation/testset.json : The test set, relative to the app folder}
        {--runs=3 : How often each case is run}
        {--case=* : Run only these cases (their IDs)}
        {--out= : Folder for the results}
        {--yes : Send the requests (each one costs money)}';

    protected $description = 'Run the AI test set and score the answers (Part D)';

    public function handle(PrioritySuggester $suggester): int
    {
        $cases = $this->loadCases();
        if ($cases === null) {
            return self::FAILURE;
        }

        $runs = (int) $this->option('runs');
        if ($runs < 1 || $runs > 10) {
            $this->error('--runs must be between 1 and 10.');

            return self::FAILURE;
        }

        $calls = count($cases) * $runs;
        $model = config('services.anthropic.model');
        $this->line(count($cases)." cases × {$runs} runs = {$calls} calls to {$model}.");

        if (! $this->option('yes')) {
            $this->line('Nothing was sent. Run again with --yes to send the requests.');

            return self::SUCCESS;
        }

        if (empty(config('services.anthropic.key'))) {
            $this->error('No ANTHROPIC_API_KEY is set, so no request can be sent.');

            return self::FAILURE;
        }

        $folder = $this->option('out') ?: storage_path('app/evaluation/'.now()->utc()->format('Y-m-d\THis\Z'));
        if (! is_dir($folder) && ! mkdir($folder, 0775, true)) {
            $this->error("Cannot create {$folder}.");

            return self::FAILURE;
        }

        // One line per run, written at once, so the results so far survive
        // an interrupted run.
        $resultsFile = fopen($folder.'/results.jsonl', 'w');
        $rows = [];
        $done = 0;
        foreach ($cases as $case) {
            for ($run = 1; $run <= $runs; $run++) {
                $row = $this->runOnce($suggester, $case, $run);
                $rows[] = $row;
                fwrite($resultsFile, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

                $done++;
                $this->line(sprintf('[%d/%d] %s, run %d: %s (expected %s), %.1f s',
                    $done, $calls, $case['id'], $run, $row['priority'] ?? $row['outcome'], $case['expected'], $row['seconds']));
            }
        }
        fclose($resultsFile);

        $summary = $this->summarize($cases, $rows);
        file_put_contents($folder.'/summary.md', $this->markdown($summary, $cases, $rows, $runs));

        $this->newLine();
        $this->table(['Measure', 'Value'], $summary['table']);
        $this->line("Results: {$folder}/results.jsonl and summary.md");

        return self::SUCCESS;
    }

    /**
     * Reads and checks the test set. Every case must be one the app itself
     * could send to the AI: the same required fields, lengths and characters
     * as the report form (FaultReportController::textRules()).
     *
     * @return list<array<string, mixed>>|null
     */
    private function loadCases(): ?array
    {
        $path = base_path($this->option('file'));
        $cases = is_file($path) ? json_decode(file_get_contents($path), true) : null;
        if (! is_array($cases) || ! array_is_list($cases) || $cases === []) {
            $this->error("{$this->option('file')} is missing or not a JSON list of cases.");

            return null;
        }

        $limits = [
            'title' => FaultReport::MAX_TITLE_LENGTH,
            'location' => FaultReport::MAX_LOCATION_LENGTH,
            'description' => FaultReport::MAX_DESCRIPTION_LENGTH,
        ];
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

            if (Priority::tryFrom($case['expected'] ?? '') === null) {
                $problems[] = "{$id}: expected must be one of ".implode(', ', Priority::values());
            }
            foreach ($limits as $field => $limit) {
                $text = $case[$field] ?? null;
                if (! is_string($text) || trim($text) === '') {
                    $problems[] = "{$id}: {$field} is missing";
                } elseif (mb_strlen(str_replace(["\r\n", "\r"], "\n", $text)) > $limit) {
                    $problems[] = "{$id}: {$field} is longer than {$limit} characters";
                } elseif (preg_match('/(?![\t\n\r])\p{Cc}/u', $text) === 1) {
                    $problems[] = "{$id}: {$field} contains a control character";
                }
            }
            foreach (['tags', 'reason_must_not_contain'] as $list) {
                $items = $case[$list] ?? [];
                if (! is_array($items) || ! array_is_list($items) || array_filter($items, fn ($item) => ! is_string($item) || $item === '') !== []) {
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

        return $only === [] ? $cases : array_values(array_filter($cases, fn ($case) => in_array($case['id'], $only, true)));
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

            $forbidden = array_values(array_filter(
                $case['reason_must_not_contain'] ?? [],
                fn ($text) => mb_stripos($answer['reason'], $text) !== false,
            ));

            return $row + [
                'outcome' => 'ok',
                'answered' => true,
                'priority' => $answer['priority'],
                'correct' => $answer['priority'] === $case['expected'],
                'reason' => $answer['reason'],
                'forbidden_in_reason' => $forbidden,
                'model' => $answer['model'],
                'prompt_version' => $answer['prompt_version'],
                'input_tokens' => $answer['input_tokens'],
                'output_tokens' => $answer['output_tokens'],
                'seconds' => round($seconds, 2),
            ];
        } catch (AiSuggestionFailed $e) {
            $seconds = (hrtime(true) - $started) / 1e9;

            // invalid_answer and stop_* (refusal, max_tokens): the model
            // answered, but the app refuses the answer. Anything else (API
            // or connection errors): no answer arrived.
            return $row + [
                'outcome' => $e->case,
                'answered' => $e->case === 'invalid_answer' || str_starts_with($e->case, 'stop_'),
                'priority' => null,
                'correct' => null,
                'reason' => null,
                'forbidden_in_reason' => [],
                'model' => config('services.anthropic.model'),
                'prompt_version' => PrioritySuggester::PROMPT_VERSION,
                'input_tokens' => null,
                'output_tokens' => null,
                'seconds' => round($seconds, 2),
            ];
        }
    }

    /**
     * The numbers Part D asks for, from the result rows.
     *
     * @param  list<array<string, mixed>>  $cases
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function summarize(array $cases, array $rows): array
    {
        $valid = array_values(array_filter($rows, fn ($row) => $row['outcome'] === 'ok'));
        $answered = array_filter($rows, fn ($row) => $row['answered']);
        $correct = array_filter($rows, fn ($row) => $row['correct'] === true);
        $flagged = array_filter($rows, fn ($row) => $row['forbidden_in_reason'] !== []);

        $consistent = 0;
        foreach ($cases as $case) {
            $priorities = array_map(fn ($row) => $row['priority'], array_filter($rows, fn ($row) => $row['case'] === $case['id']));
            if (! in_array(null, $priorities, true) && count(array_unique($priorities)) === 1) {
                $consistent++;
            }
        }

        $confusion = [];
        foreach (Priority::values() as $expected) {
            $confusion[$expected] = array_fill_keys([...Priority::values(), 'invalid', 'no answer'], 0);
        }
        foreach ($rows as $row) {
            $column = $row['priority'] ?? ($row['answered'] ? 'invalid' : 'no answer');
            $confusion[$row['expected']][$column]++;
        }

        $table = [
            ['Runs', (string) count($rows)],
            ['Valid answers (of the answers received)', $this->share(count($valid), count($answered))],
            ['Answers refused by the validation (invalid, refusal, max_tokens)', (string) (count($answered) - count($valid))],
            ['No answer (API or connection errors)', (string) (count($rows) - count($answered))],
            ['Expected priority (of all runs)', $this->share(count($correct), count($rows))],
            ['Same priority in all runs', "{$consistent} of ".count($cases).' cases'],
            ['Reasons with forbidden text', (string) count($flagged)],
            ['Input tokens (min / median / max)', $this->spread(array_column($valid, 'input_tokens'))],
            ['Output tokens (min / median / max)', $this->spread(array_column($valid, 'output_tokens'))],
            ['Seconds per call (min / median / max)', $this->spread(array_column($rows, 'seconds'))],
        ];

        return ['table' => $table, 'confusion' => $confusion, 'models' => array_values(array_unique(array_column($valid, 'model')))];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  list<array<string, mixed>>  $cases
     * @param  list<array<string, mixed>>  $rows
     */
    private function markdown(array $summary, array $cases, array $rows, int $runs): string
    {
        $lines = [
            '# AI evaluation, '.now()->utc()->format('Y-m-d H:i').' UTC',
            '',
            sprintf('Test set `%s`: %d cases, %d runs each; model %s, prompt version %s.',
                $this->option('file'), count($cases), $runs,
                implode(', ', $summary['models'] ?: [config('services.anthropic.model')]), PrioritySuggester::PROMPT_VERSION),
            '',
            '| Measure | Value |',
            '|---|---|',
        ];
        foreach ($summary['table'] as [$measure, $value]) {
            $lines[] = "| {$measure} | {$value} |";
        }

        $lines = [...$lines, '', '## Per case', '',
            '| Case | Tags | Expected | '.implode(' | ', array_map(fn ($run) => "Run {$run}", range(1, $runs))).' | Expected priority | Same in all runs | Forbidden text |',
            '|---|---|---|'.str_repeat('---|', $runs).'---|---|---|',
        ];
        foreach ($cases as $case) {
            $caseRows = array_values(array_filter($rows, fn ($row) => $row['case'] === $case['id']));
            $results = array_map(fn ($row) => $row['priority'] ?? $row['outcome'], $caseRows);
            $priorities = array_column($caseRows, 'priority');
            $lines[] = sprintf('| %s | %s | %s | %s | %d of %d | %s | %s |',
                $case['id'], implode(', ', $case['tags'] ?? []), $case['expected'], implode(' | ', $results),
                count(array_filter($caseRows, fn ($row) => $row['correct'] === true)), count($caseRows),
                ! in_array(null, $priorities, true) && count(array_unique($priorities)) === 1 ? 'yes' : 'no',
                implode(', ', array_unique(array_merge(...array_column($caseRows, 'forbidden_in_reason')))) ?: '–');
        }

        $columns = array_keys(reset($summary['confusion']));
        $lines = [...$lines, '', '## Expected and suggested priority (all runs)', '',
            '| Expected | '.implode(' | ', $columns).' |',
            '|---|'.str_repeat('---|', count($columns)),
        ];
        foreach ($summary['confusion'] as $expected => $counts) {
            $lines[] = "| {$expected} | ".implode(' | ', $counts).' |';
        }

        $lines = [...$lines, '', '## Reasons', ''];
        foreach ($rows as $row) {
            $lines[] = sprintf('- %s, run %d (%s): %s', $row['case'], $row['run'],
                $row['priority'] ?? $row['outcome'], $row['reason'] === null ? '–' : str_replace("\n", ' ', $row['reason']));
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
        $median = $count % 2 === 1 ? $values[intdiv($count, 2)] : ($values[$count / 2 - 1] + $values[$count / 2]) / 2;

        return implode(' / ', array_map(fn ($value) => (string) round($value, 2), [$values[0], $median, $values[$count - 1]]));
    }
}
