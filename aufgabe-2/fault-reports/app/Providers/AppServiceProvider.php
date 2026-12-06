<?php

namespace App\Providers;

use App\Models\FaultReport;
use App\Models\User;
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
        //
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
    }
}
