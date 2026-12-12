<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The sign-in, registration and password-reset pages. What their script does
 * is tested in tests/js/login.test.js; here only what the server sends.
 */
class SignInPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The pages with the Firebase form (components/firebase-form.blade.php).
     */
    private const PAGES = ['/login', '/register', '/forgot-password'];

    public function test_the_sign_in_page_has_one_submit_button_and_links_to_registration(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-mode="sign-in"', false)
            ->assertSee('<button type="submit" id="sign-in"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('password.request').'"', false);
    }

    public function test_registration_has_a_page_of_its_own(): void
    {
        // Review U2 and R8: not a second button on the sign-in form, so the
        // page can say what to do, password managers offer a new password, and
        // Enter submits.
        $this->get('/register')
            ->assertOk()
            ->assertSee('Create an account')
            ->assertSee('data-mode="register"', false)
            ->assertSee('<button type="submit" id="register"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_the_forgot_password_page_asks_only_for_the_email(): void
    {
        // Review R13: a way back in for people who forgot their password, or
        // whose address someone else registered first.
        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('data-mode="reset"', false)
            ->assertSee('<button type="submit" id="send-reset-link"', false)
            ->assertDontSee('id="password"', false)
            ->assertSee('href="'.route('login').'"', false);
    }

    public function test_email_and_password_fields_have_no_name_so_no_form_sends_them(): void
    {
        // Browsers only send fields that have a name. Email and password go to
        // Firebase through the script, never to this server.
        foreach (self::PAGES as $url) {
            $html = $this->get($url)->getContent();

            $this->assertStringContainsString('id="email"', $html, $url);
            $this->assertStringNotContainsString('name="email"', $html, $url);
            $this->assertStringNotContainsString('name="password"', $html, $url);
        }
    }

    public function test_the_message_area_is_on_the_page_from_the_start(): void
    {
        // Review R7: present and empty, not hidden, so that screen readers
        // announce the messages the script puts in.
        foreach (self::PAGES as $url) {
            $this->get($url)->assertSee('<div id="message" role="status"></div>', false);
        }
    }

    public function test_both_pages_carry_firebases_public_web_config(): void
    {
        config(['services.firebase' => [
            'project_id' => 'demo-project',
            'api_key' => 'demo-api-key',
            'auth_domain' => 'demo-project.firebaseapp.com',
            'app_id' => '1:123:web:abc',
        ]]);

        foreach (self::PAGES as $url) {
            $this->get($url)
                ->assertSee('data-api-key="demo-api-key"', false)
                ->assertSee('data-auth-domain="demo-project.firebaseapp.com"', false)
                ->assertSee('data-project-id="demo-project"', false)
                ->assertSee('data-app-id="1:123:web:abc"', false);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public static function firebaseConfigValues(): array
    {
        return [
            'API key' => ['api_key'],
            'auth domain' => ['auth_domain'],
            'project ID' => ['project_id'],
            'app ID' => ['app_id'],
        ];
    }

    #[DataProvider('firebaseConfigValues')]
    public function test_without_a_firebase_config_value_the_pages_say_that_sign_in_is_unavailable(string $key): void
    {
        // Review R1: without it, Firebase's script can't start, and the
        // disabled buttons would stay without a word.
        config(["services.firebase.$key" => '']);

        foreach (self::PAGES as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Sign-in is not available right now. Please try again later.')
                ->assertDontSee('id="credentials"', false)
                ->assertDontSee('id="message"', false);
        }
    }

    public function test_signed_in_people_are_sent_from_these_pages_to_their_reports(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (self::PAGES as $url) {
            $this->get($url)->assertRedirect(route('reports.index'));
        }
    }
}
