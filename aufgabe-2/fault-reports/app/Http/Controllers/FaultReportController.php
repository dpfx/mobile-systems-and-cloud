<?php

namespace App\Http\Controllers;

use App\Models\FaultReport;
use App\Services\PrioritySuggester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class FaultReportController extends Controller
{
    /**
     * List all reports, newest first.
     */
    public function index()
    {
        $reports = FaultReport::latest()->get();

        return view('reports.index', ['reports' => $reports]);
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
        return redirect()->route('reports.create')->withInput($request->except('priority'));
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
            'reporter_name' => ['required', 'string', 'max:255'],
            'reporter_email' => ['required', 'email', 'max:255'],
            'priority' => ['required', Rule::in(FaultReport::PRIORITIES)],
        ]);

        // Take the suggestion out of the session (if there is one) and save it too.
        $suggestion = $request->session()->pull('suggestion');

        $report = FaultReport::create([
            ...$validated,
            'ai_priority' => $suggestion['priority'] ?? null,
            'ai_reason' => $suggestion['reason'] ?? null,
        ]);

        return redirect()
            ->route('reports.show', $report)
            ->with('status', 'Thank you. Your report has been saved.');
    }

    /**
     * Show one report with all its details.
     */
    public function show(FaultReport $report)
    {
        return view('reports.show', ['report' => $report]);
    }
}
