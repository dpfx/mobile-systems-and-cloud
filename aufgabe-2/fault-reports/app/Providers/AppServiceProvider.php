<?php

namespace App\Providers;

use Anthropic\Client;
use App\Models\FaultReport;
use App\Models\User;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
        // "approved" check runs (SubstituteBindings comes first).
        Route::bind('account', function (string $id) {
            /** @var User|null $user */
            $user = Auth::user();
            abort_unless($user?->isFacility(), 403);

            return User::findOrFail($id);
        });
    }
}
