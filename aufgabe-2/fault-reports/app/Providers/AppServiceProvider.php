<?php

namespace App\Providers;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
    }
}
