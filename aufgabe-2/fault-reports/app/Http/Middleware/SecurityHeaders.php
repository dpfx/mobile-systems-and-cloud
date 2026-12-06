<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds security headers to every response (finding S4).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // The browser may load scripts, styles, fonts and data only from this
        // app, and no other site may show it in a frame. Step 2 adds the
        // Firebase addresses that the login needs.
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "img-src 'self' data:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]));

        // The same frame rule for older browsers that ignore frame-ancestors.
        $response->headers->set('X-Frame-Options', 'DENY');

        // The browser must not guess a different file type than the one we send.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Other sites only learn our domain, not the full address of the page.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Use HTTPS for a year. Browsers only accept this header over HTTPS.
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // PHP adds "X-Powered-By: PHP/<version>" itself. Removing it hides the
        // version (the container image also turns it off, step 6).
        header_remove('X-Powered-By');

        return $response;
    }
}
