<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds security headers to every response (finding S4).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // A new random value (nonce) for each request. Laravel adds it to the
        // tags it writes into the page, including the inline <style> with the
        // font rules from @fonts; the policy below allows only inline styles
        // that carry this value (review finding R1).
        Vite::useCspNonce();

        $response = $next($request);

        // The browser may load scripts, styles, fonts and data only from this
        // app, and no other site may show it in a frame. The sign-in script may
        // also talk to Firebase's sign-in host, identitytoolkit: sign-in,
        // registration and Firebase's emails go there (read from the installed
        // SDK 13.4.0). The SDK's other host, securetoken, only renews a token
        // shortly before it expires, which never happens here: the token is
        // handed over seconds after the sign-in (review R4).
        // If reCAPTCHA protection for sign-in is ever switched on in Firebase,
        // the SDK loads a script from www.google.com; this policy would block it.
        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "connect-src 'self' https://identitytoolkit.googleapis.com",
            "style-src 'self' 'nonce-".Vite::cspNonce()."'",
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
