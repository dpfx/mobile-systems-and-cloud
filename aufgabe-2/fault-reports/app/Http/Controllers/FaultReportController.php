<?php

namespace App\Http\Controllers;

use App\Enums\Priority;
use App\Enums\ReportStatus;
use App\Models\FaultReport;
use App\Services\PrioritySuggester;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

class FaultReportController extends Controller
{
    /**
     * List reports, newest first: the facility team sees all of them (with the
     * reporter), a reporter only their own (finding S1).
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $reports = $user->isFacility()
            ? FaultReport::with('user')->latest()->get()
            : $user->faultReports()->latest()->get();

        return view('reports.index', [
            'reports' => $reports,
            'showReporter' => $user->isFacility(),
        ]);
    }

    /**
     * Show the form for reporting a fault.
     */
    public function create(Request $request)
    {
        // The last suggestion is kept in the session (see suggest()). When the
        // form is opened fresh, and not after a redirect back to it, forget any
        // suggestion left over from an earlier, unfinished report.
        if (! $request->session()->hasOldInput()) {
            $request->session()->forget('suggestion');
        }

        return view('reports.create', [
            'suggestion' => $request->session()->get('suggestion'),
        ]);
    }

    /**
     * Ask Claude for a priority, then go back to the form with the suggestion.
     */
    public function suggest(Request $request, PrioritySuggester $suggester)
    {
        // Claude only needs the fault itself to suggest a priority.
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $suggestion = $suggester->suggest(
                $validated['title'],
                $validated['location'],
                $validated['description'],
            );
        } catch (RuntimeException $e) {
            // Log the details (to stderr, see config/logging.php), show a short message.
            report($e);
            $request->session()->forget('suggestion');

            return redirect()->route('reports.create')->withInput()->withErrors(['suggestion' => $e->getMessage()]);
        }

        // Kept in the session, not in a hidden form field, so that the saved
        // AI suggestion is really what Claude said.
        $request->session()->put('suggestion', $suggestion);

        // Leave out an earlier priority choice, so the new suggestion is preselected.
        return redirect()->route('reports.create')->withInput($request->except('reported_priority'));
    }

    /**
     * Save a new report.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            // The reporter's view; the facility team sets the final priority.
            'reported_priority' => ['required', Rule::enum(Priority::class)],
        ]);

        // Take the suggestion out of the session (if there is one) and save it
        // too, but only with a known priority: the database refuses others
        // (finding Q3). The full check of the AI's answer comes in step 3.
        $suggestion = $request->session()->pull('suggestion');
        // tryFrom() needs a string (null is deprecated in PHP 8.3); without a
        // suggestion, '' matches no priority and gives null (review R9).
        $aiPriority = Priority::tryFrom($suggestion['priority'] ?? '');

        // Created through the signed-in account, which sets user_id. Name and
        // email are no longer typed into the form; the account provides them.
        $report = $request->user()->faultReports()->create([
            ...$validated,
            'ai_priority' => $aiPriority,
            'ai_reason' => $aiPriority ? $suggestion['reason'] : null,
        ]);

        return redirect()
            ->route('reports.show', $report)
            ->with('status', 'Thank you. Your report has been saved.');
    }

    /**
     * Show one report with all its details, if the policy allows it: one's own
     * report, or any report for the facility team. Otherwise 404.
     */
    public function show(Request $request, FaultReport $report)
    {
        Gate::authorize('view', $report);

        return view('reports.show', [
            'report' => $report,
            'showReporter' => $request->user()->isFacility(),
        ]);
    }

    /**
     * The facility team sets the final priority and the status (finding Q2).
     * Someone else's report is 404 already (route binding); a reporter's own
     * report is 403 (policy).
     */
    public function update(Request $request, FaultReport $report): RedirectResponse
    {
        Gate::authorize('update', $report);

        $validated = $request->validate([
            'priority' => ['required', Rule::enum(Priority::class)],
            'status' => ['required', Rule::enum(ReportStatus::class)],
        ]);

        $report->priority = Priority::from($validated['priority']);
        $report->status = ReportStatus::from($validated['status']);
        $report->save();

        // Who changed which report, as IDs only: no report text in the log.
        Log::info('Report triaged', [
            'report_id' => $report->id,
            'priority' => $report->priority->value,
            'status' => $report->status->value,
            'by_user_id' => $request->user()->id,
        ]);

        return redirect()->route('reports.show', $report)->with('status', 'Priority and status saved.');
    }
}
