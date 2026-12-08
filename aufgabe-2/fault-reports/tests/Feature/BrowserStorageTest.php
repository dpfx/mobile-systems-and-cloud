<?php

namespace Tests\Feature;

use App\Http\Middleware\PreventRequestForgery;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as BasePreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * What the app stores in the browser (Part E, decision (a); § 25 TDDDG,
 * research.md topic 14): the session cookie, but not Laravel's unused
 * XSRF-TOKEN cookie.
 */
class BrowserStorageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return [
            'sign-in' => ['/login'],
            'registration' => ['/register'],
            'privacy notice' => ['/privacy'],
            'password reset' => ['/forgot-password'],
            'legal notice' => ['/legal-notice'],
        ];
    }

    #[DataProvider('pages')]
    public function test_pages_set_the_session_cookie_but_no_xsrf_token_cookie(string $page): void
    {
        $this->get($page)
            ->assertOk()
            ->assertCookie(config('session.cookie'))
            ->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_pages_after_signing_in_set_no_xsrf_token_cookie_either(): void
    {
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_the_web_pages_keep_the_csrf_check_with_the_apps_class(): void
    {
        // The app's class replaces Laravel's in the "web" group: the check on
        // every form stays, only the cookie goes. (Laravel skips the check
        // itself in tests, so a browser sign-in on the deployed app proves it.)
        $web = $this->app->make(Kernel::class)->getMiddlewareGroups()['web'];

        $this->assertContains(PreventRequestForgery::class, $web);
        $this->assertNotContains(BasePreventRequestForgery::class, $web);
        $this->assertFalse($this->app->make(PreventRequestForgery::class)->shouldAddXsrfTokenCookie());
    }
}
