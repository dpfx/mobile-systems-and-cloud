<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\ReportStatus;
use App\Exceptions\AiSuggestionFailed;
use App\Models\FaultReport;
use App\Models\Setting;
use App\Models\User;
use App\Services\PrioritySuggester;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FaultReportController extends Controller
{
    /**
     * For textRules(): Laravel's own message for not_regex ("format is
     * invalid") wouldn't tell the person what is wrong.
     */
    private const TEXT_MESSAGES = [
        'not_regex' => 'The :attribute contains characters that are not allowed.',
    ];

    /**
     * List reports, newest first: the facility team sees all of them (with the
     * reporter), a reporter only their own (finding S1).
     *
     * #[CurrentUser] gives the signed-in account; the routes require one.
     */
    public function index(#[CurrentUser] User $user): View
    {
        // One page at a time (finding A5; page size in FaultReport::$perPage).
        // The ID decides between reports with the same time; without a fixed
        // order, such a report could appear on two pages or on none.
        $reports = $user->isFacility()
            ? FaultReport::with('user')->latest()->orderByDesc('id')->paginate()
            : $user->faultReports()->latest()->orderByDesc('id')->paginate();

        return view('reports.index', [
            'reports' => $reports,
            'showReporter' => $user->isFacility(),
        ]);
    }

    /**
     * Show the form for reporting a fault.
     */
    public function create(Request $request): View
    {
        // The last suggestion is kept in the session (see suggest()). When the
        // form is opened fresh, and not after a redirect back to it, forget any
        // suggestion left over from an earlier, unfinished report.
        if (! $request->session()->hasOldInput()) {
            $request->session()->forget('suggestion');
        }

        // The texts from the last attempt, for the form. A field sent as
        // something other than text (e.g. title[]=x) was refused by the
        // validation and starts empty; reading it as text gave a 500 error
        // page (PHPStan finding cast.string, Task 3).
        $oldText = [];
        foreach (['title', 'location', 'description'] as $field) {
            $value = $request->old($field);
            $oldText[$field] = is_string($value) ? $value : '';
        }

        // And forget it if the text was changed since (e.g. a failed save with
        // an edited description): the form shows only what saving would keep
        // (review R9).
        $suggestion = $request->session()->get('suggestion');
        if ($suggestion !== null && ($suggestion['text_hash'] ?? null) !== $this->textHash($oldText)) {
            $request->session()->forget('suggestion');
            $suggestion = null;
        }

        return view('reports.create', [
            'oldText' => $oldText,
            'suggestion' => $suggestion,
            // Without the AI, the form shows a note instead of the button.
            'aiEnabled' => Setting::aiEnabled(),
        ]);
    }

    /**
     * Ask Claude for a priority, then go back to the form with the suggestion.
     */
    public function suggest(Request $request, PrioritySuggester $suggester): RedirectResponse
    {
        // Claude only needs the fault itself to suggest a priority.
        $this->normalizeLineBreaks($request);
        $validated = $request->validate($this->textRules(), self::TEXT_MESSAGES);

        // The kill switch (php artisan ai:off, decision 5c): no call at all.
        if (! Setting::aiEnabled()) {
            $request->session()->forget('suggestion');

            return redirect()->route('reports.create')->withInput()
                ->withErrors(['suggestion' => AiSuggestionFailed::UNAVAILABLE]);
        }

        try {
            $suggestion = $suggester->suggest(
                $validated['title'],
                $validated['location'],
                $validated['description'],
            );
        } catch (AiSuggestionFailed $e) {
            // PrioritySuggester has logged the details; the message is safe to
            // show (finding AI-S6).
            $request->session()->forget('suggestion');

            return redirect()->route('reports.create')->withInput()->withErrors(['suggestion' => $e->getMessage()]);
        }

        // Kept in the session, not in a hidden form field, so that the saved
        // AI suggestion is really what Claude said; together with a
        // fingerprint of the text it was made for (finding K2).
        $request->session()->put('suggestion', [...$suggestion, 'text_hash' => $this->textHash($validated)]);

        // Leave out an earlier priority choice, so the new suggestion is preselected.
        return redirect()->route('reports.create')->withInput($request->except('reported_priority'));
    }

    /**
     * Save a new report.
     */
    public function store(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->normalizeLineBreaks($request);
        $validated = $request->validate([
            ...$this->textRules(),
            // The reporter's view; the facility team sets the final priority.
            'reported_priority' => ['required', Rule::enum(Priority::class)],
        ], self::TEXT_MESSAGES);

        // Take the suggestion out of the session (if there is one). It is
        // saved only if it was made for exactly this text: after an edit, or
        // from a second tab, it would describe another report (finding K2).
        $suggestion = $request->session()->pull('suggestion');
        if (($suggestion['text_hash'] ?? null) !== $this->textHash($validated)) {
            $suggestion = null;
        }

        // And only with a known priority: the database refuses others (finding
        // Q3). tryFrom() needs a string (null is deprecated in PHP 8.3);
        // without a suggestion, '' matches no priority and gives null (R9).
        $aiPriority = Priority::tryFrom($suggestion['priority'] ?? '');
        $aiFields = $aiPriority === null ? [] : [
            'ai_priority' => $aiPriority,
            'ai_reason' => $suggestion['reason'],
            // Which model and prompt made it, and its tokens (finding K4).
            'ai_model' => $suggestion['model'],
            'ai_prompt_version' => $suggestion['prompt_version'],
            'ai_input_tokens' => $suggestion['input_tokens'],
            'ai_output_tokens' => $suggestion['output_tokens'],
        ];

        // Created through the signed-in account, which sets user_id. Name and
        // email are no longer typed into the form; the account provides them.
        // The AI fields are not fillable (AI-S7): they are set here on
        // purpose, from the session, never from what the form sends.
        $report = $user->faultReports()->make($validated);
        $report->forceFill($aiFields)->save();

        return redirect()
            ->route('reports.show', $report)
            ->with('status', 'Thank you. Your report has been saved.');
    }

    /**
     * Show one report with all its details, if the policy allows it: one's own
     * report, or any report for the facility team. Otherwise 404.
     */
    public function show(#[CurrentUser] User $user, FaultReport $report): View
    {
        Gate::authorize('view', $report);

        return view('reports.show', [
            'report' => $report,
            'showReporter' => $user->isFacility(),
        ]);
    }

    /**
     * The facility team sets the final priority and the status (finding Q2).
     * Someone else's report is 404 already (route binding); a reporter's own
     * report is 403 (policy).
     */
    public function update(Request $request, #[CurrentUser] User $user, FaultReport $report): RedirectResponse
    {
        Gate::authorize('update', $report);

        $validated = $request->validate([
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(ReportStatus::class)],
        ]);

        $priority = Priority::from($validated['priority']);
        $status = ReportStatus::from($validated['status']);
        $report->priority = $priority;
        $report->status = $status;
        $report->save();

        // Who changed which report, as IDs only: no report text in the log.
        Log::info('Report triaged', [
            'report_id' => $report->id,
            'priority' => $priority->value,
            'status' => $status->value,
            'by_user_id' => $user->id,
        ]);

        return redirect()->route('reports.show', $report)->with('status', 'Priority and status saved.');
    }

    /**
     * The rules for a report's text, the same for the suggestion and for
     * saving (decision 4a). "max" counts characters, not bytes.
     *
     * No control characters except tab and line breaks: Postgres would
     * silently cut the text at a NUL byte (review R5 of step 3). The pattern
     * finds a control character (\p{Cc}) that is not a tab, line feed or
     * carriage return. Thanks to the /u flag it also refuses text that isn't
     * valid UTF-8, which the database would reject with an error. Emoji and
     * all languages stay allowed.
     *
     * @return array<string, list<string>>
     */
    private function textRules(): array
    {
        $noControlCharacters = 'not_regex:/(?![\t\n\r])\p{Cc}/u';

        return [
            'title' => ['required', 'string', 'max:'.FaultReport::MAX_TITLE_LENGTH, $noControlCharacters],
            'location' => ['required', 'string', 'max:'.FaultReport::MAX_LOCATION_LENGTH, $noControlCharacters],
            'description' => ['required', 'string', 'max:'.FaultReport::MAX_DESCRIPTION_LENGTH, $noControlCharacters],
        ];
    }

    /**
     * Browsers send a line break as CR LF, but count it as one character for
     * the form's maxlength. So line breaks become LF before the check, and
     * the server counts like the form (review E1 of step 4). A lone CR
     * becomes LF too. Both suggest() and store() do this, so the fingerprint
     * of a suggestion still matches when the report is saved.
     */
    private function normalizeLineBreaks(Request $request): void
    {
        foreach (['title', 'location', 'description'] as $field) {
            $value = $request->input($field);
            if (is_string($value)) {
                $request->merge([$field => str_replace(["\r\n", "\r"], "\n", $value)]);
            }
        }
    }

    /**
     * A fingerprint of the text a suggestion was made for (finding K2).
     * serialize() turns the three fields into one string that can't be
     * confused with a different split of the same characters.
     *
     * @param  array<string, string>  $fields
     */
    private function textHash(array $fields): string
    {
        return hash('sha256', serialize([$fields['title'], $fields['location'], $fields['description']]));
    }
}
