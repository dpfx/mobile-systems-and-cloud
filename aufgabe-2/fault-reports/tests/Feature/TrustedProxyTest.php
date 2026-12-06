<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Finding AI-C7 and review findings R3 and R4: proxy headers are trusted only
 * from the direct peer, and only X-Forwarded-For and X-Forwarded-Proto.
 */
class TrustedProxyTest extends TestCase
{
    public function test_forged_proxy_headers_do_not_change_ip_or_host(): void
    {
        // A route that exists only in this test and reports what Laravel sees.
        Route::get('/test-only/request-info', fn (Request $request) => [
            'ip' => $request->ip(),
            'secure' => $request->isSecure(),
            'host' => $request->getHost(),
        ]);

        // Simulates the front end (10.0.0.5) forwarding a request: the client
        // put a fake address (6.6.6.6) into X-Forwarded-For and a fake host
        // into X-Forwarded-Host; the front end added the real address (1.2.3.4).
        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])
            ->withHeaders([
                'X-Forwarded-For' => '6.6.6.6, 1.2.3.4',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Host' => 'evil.example',
            ])
            ->getJson('/test-only/request-info');

        $response->assertExactJson([
            'ip' => '1.2.3.4',     // the address the front end saw, not the fake one
            'secure' => true,      // the original request used HTTPS
            'host' => 'localhost', // X-Forwarded-Host is ignored
        ]);
    }
}
