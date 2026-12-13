<?php

namespace App\Providers;

use Anthropic\Client;
use App\Exceptions\AiSuggestionFailed;
use App\Models\FaultReport;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One Claude client, with the settings from config/services.php. The
        // timeouts are set on the HTTP client (Guzzle), because the SDK doesn't
        // enforce them itself (finding A2). The key is passed even when empty:
        // with no key at all, the SDK would look for other credentials on the
        // machine. Tests give the client a fake HTTP client instead.
        $this->app->singleton(Client::class, function () {
            $config = config('services.anthropic');

            return new Client(
                apiKey: (string) $config['key'],
                baseUrl: $config['base_url'],
                requestOptions: [
                    'transporter' => new GuzzleClient([
                        'timeout' => $config['timeout'],
                        'connect_timeout' => $config['connect_timeout'],
                    ]),
                    'maxRetries' => $config['max_retries'],
                ],
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The health check at /up also checks the database (finding A3). If the
        // query fails, Laravel answers /up with status 500 and logs the error.
        // The Claude API is not checked here: every check would be a paid call.
        // The parameter's type tells Laravel which event this closure listens to.
        Event::listen(function (DiagnosingHealth $event): void {
            DB::select('select 1');
        });

        // {report} in a URL is looked up only among the reports the signed-in
        // person may see: all of them for the facility team, otherwise their
        // own. Someone else's report therefore gives exactly the same 404 as one
        // that doesn't exist (AI review finding S3, review finding R6). This
        // runs after the sign-in check, so guests are sent to sign in first.
        Route::bind('report', function (string $id) {
            /** @var User|null $user */
            $user = Auth::user();

            $reports = $user?->isFacility()
                ? FaultReport::query()
                : FaultReport::where('user_id', $user?->id);

            return $reports->findOrFail($id);
        });

        // {account} in the approval routes is looked up only for the facility
        // team. Everyone else gets 403 for every number, whether the account
        // exists or not, so the routes don't tell which IDs exist (review R3).
        // Needed because Laravel resolves route parameters before the
        // controller checks who may decide (UserPolicy).
        Route::bind('account', function (string $id) {
            /** @var User|null $user */
            $user = Auth::user();
            abort_unless($user?->isFacility() === true, 403);

            return User::findOrFail($id);
        });

        $this->defineRateLimits();
    }

    /**
     * The rate limits of decision 4b against runaway costs (finding S2). The
     * "throttle" middleware in routes/web.php uses them by name. It runs after
     * the sign-in and "approved" checks (bootstrap/app.php), so only approved
     * accounts are counted. For each request, Laravel first checks all of its
     * limits, then counts the request for each of them, and only then runs
     * the controller. So a refused request isn't counted, and one that fails
     * later (e.g. Claude doesn't answer) is (decision 5b). Each limit of one
     * name gets its own key ("by"), as Laravel's documentation asks for. The
     * counters are kept in the default cache (CACHE_STORE; the database in
     * production).
     *
     * A refused request goes back to its page with a message, instead of
     * Laravel's 429 page (step 4, decision 2).
     *
     * Requests that arrive at the same moment can all pass the check before
     * any of them is counted, so a burst can go slightly over a limit.
     */
    private function defineRateLimits(): void
    {
        // The limits run after the sign-in check, so there is always a user;
        // the fallback to the IP address follows Laravel's documented pattern.
        RateLimiter::for('ai-suggestions', function (Request $request) {
            $userId = $request->user()?->id ?: $request->ip();

            return [
                Limit::perMinute(config('limits.ai_suggestions_per_minute'))
                    ->by('minute:'.$userId)
                    ->response(fn () => $this->backToReportForm('suggestion', AiSuggestionFailed::LIMIT_REACHED)),
                Limit::perDay(config('limits.ai_suggestions_per_day'))
                    ->by('day:'.$userId)
                    ->response(fn () => $this->backToReportForm('suggestion', AiSuggestionFailed::LIMIT_REACHED)),
                // All people together. The person can't do anything about
                // this one, so the message is "not available".
                Limit::perDay(config('limits.ai_suggestions_per_day_total'))
                    ->by('all')
                    ->response(fn () => $this->backToReportForm('suggestion', AiSuggestionFailed::UNAVAILABLE)),
            ];
        });

        RateLimiter::for('reports', function (Request $request) {
            return Limit::perHour(config('limits.reports_per_hour'))
                ->by($request->user()?->id ?: $request->ip())
                ->response(fn () => $this->backToReportForm('save', 'You have saved many reports in a short time. Please try again later.'));
        });

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(config('limits.sign_ins_per_minute'))
                ->by($request->ip())
                ->response(fn () => redirect()->route('login')->withErrors([
                    'login' => 'Too many sign-in attempts from your network. Please wait a minute and try again.',
                ]));
        });
    }

    /**
     * Back to the report form with everything that was typed and a message
     * under $field. An AI suggestion in the session stays: the form shows it
     * only if it was made for this text (FaultReportController::create()).
     */
    private function backToReportForm(string $field, string $message): RedirectResponse
    {
        return redirect()->route('reports.create')->withInput()->withErrors([$field => $message]);
    }
}
