<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only approved accounts through. Pending and rejected accounts are sent
 * to the status page, so they can neither see reports nor trigger the paid AI
 * suggestion.
 */
class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isApproved()) {
            return redirect()->route('account.status');
        }

        return $next($request);
    }
}
