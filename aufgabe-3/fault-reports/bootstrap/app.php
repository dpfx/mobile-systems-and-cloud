<?php

use App\Http\Middleware\EnsureUserIsApproved;
use App\Http\Middleware\PreventRequestForgery;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as BasePreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // On Cloud Run, requests reach the container through Google's front end,
        // which ends HTTPS and passes the original scheme and client address in
        // X-Forwarded-Proto and X-Forwarded-For (finding AI-C7).
        // - at: 'REMOTE_ADDR' trusts only the direct peer, the front end ('*'
        //   would trust every address, so a client could fake its IP and get
        //   around the per-IP limits).
        // - headers: only these two. A client-sent X-Forwarded-Host or -Prefix
        //   is ignored, so it can't change the app's links (review R3).
        // Checked on Cloud Run (step 6c): the IP Laravel sees is the client
        // address in Cloud Run's request log, and a client-sent
        // X-Forwarded-For changes neither.
        $middleware->trustProxies(
            at: 'REMOTE_ADDR',
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );

        // prepend, not append: as the outermost middleware it also adds the
        // headers to responses that Laravel's own middleware creates before a
        // route runs, e.g. 413 for a too large request or 503 in maintenance
        // mode (review R6).
        $middleware->prepend(SecurityHeaders::class);

        // The protection against cross-site request forgery, without the unused
        // XSRF-TOKEN cookie (Part E, see the class).
        $middleware->web(replace: [
            BasePreventRequestForgery::class => PreventRequestForgery::class,
        ]);

        // The name used in routes/web.php for "approved accounts only".
        $middleware->alias(['approved' => EnsureUserIsApproved::class]);

        // "approved" runs before the rate limits (review R1 of step 4).
        // Laravel sorts some middleware by a priority list, and the rate
        // limiter (throttle) is on it, right after the sign-in check;
        // "approved" isn't, so it would run only after the throttle. Then
        // requests from pending and rejected accounts would be counted, also
        // in the daily total for everyone.
        $middleware->prependToPriorityList(
            before: ThrottleRequests::class,
            prepend: EnsureUserIsApproved::class,
        );

        // Signed-in people who open /login go to their reports. (Guests who open
        // a protected page go to the route named "login", Laravel's default.)
        $middleware->redirectUsersTo(fn () => route('reports.index'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
