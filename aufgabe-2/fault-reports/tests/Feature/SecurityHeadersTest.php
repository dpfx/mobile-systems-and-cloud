<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Finding S4 and review findings R5 and R6: every response carries the
 * complete set of security headers, error responses included.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_the_security_headers(): void
    {
        // The sign-in page, the one page guests can open.
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertSecurityHeaders($response);
    }

    public function test_error_responses_send_the_security_headers_too(): void
    {
        // A route that doesn't exist.
        $notFound = $this->get('/no-such-page');
        $notFound->assertNotFound();
        $this->assertSecurityHeaders($notFound);

        // A request that claims to be larger than PHP's post_max_size. Laravel's
        // ValidatePostSize middleware rejects it before any route runs.
        $tooLarge = $this->withServerVariables(['CONTENT_LENGTH' => PHP_INT_MAX])->post('/reports');
        $tooLarge->assertStatus(413);
        $this->assertSecurityHeaders($tooLarge);
    }

    public function test_inline_styles_carry_the_nonce_from_the_policy(): void
    {
        // Every page contains the inline <style> written by @fonts in the layout.
        $response = $this->get('/login');

        $response->assertOk();
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $match);
        $this->assertNotEmpty($match, 'The policy has no nonce.');

        preg_match_all('/<style[^>]*>/', $response->getContent(), $styleTags);
        $this->assertNotEmpty($styleTags[0], 'The page has no inline <style>, so this test checks nothing.');
        foreach ($styleTags[0] as $tag) {
            $this->assertStringContainsString('nonce="'.$match[1].'"', $tag);
        }
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    /**
     * Checks all headers, and the whole policy rather than parts of it, so that
     * removing any directive makes the test fail.
     */
    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // The nonce changes with every request, so take it from the header.
        $csp = (string) $response->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([^']+)'/", $csp, $match);
        $this->assertNotEmpty($match, 'The policy has no nonce.');

        $this->assertSame(
            "default-src 'self'; connect-src 'self' https://identitytoolkit.googleapis.com https://securetoken.googleapis.com; "
            ."style-src 'self' 'nonce-{$match[1]}'; img-src 'self' data:; "
            ."object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
            $csp,
        );
    }
}
