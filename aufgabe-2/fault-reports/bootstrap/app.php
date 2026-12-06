<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // On Cloud Run, requests arrive through Google's front end, which ends
        // HTTPS and passes the original scheme and client address in
        // X-Forwarded-* headers. Trust these headers only from the address the
        // request came from, not from anyone ('*' would trust every address),
        // so clients can't fake their IP for the per-IP limits (finding AI-C7).
        $middleware->trustProxies(at: 'REMOTE_ADDR');

        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
