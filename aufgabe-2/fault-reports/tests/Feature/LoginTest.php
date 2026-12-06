<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\InvalidFirebaseToken;
use App\Models\User;
use App\Services\FirebaseIdentity;
use App\Services\FirebaseTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

/**
 * Sign-in and sign-out (finding S1). The token check itself is tested in
 * FirebaseTokenVerifierTest; here it is replaced by a fake.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_see_the_sign_in_page(): void
    {
        $this->get('/login')->assertOk()->assertSee('Create account');
    }

    public function test_the_sign_in_page_carries_firebases_public_web_config(): void
    {
        config(['services.firebase' => [
            'project_id' => 'demo-project',
            'api_key' => 'demo-api-key',
            'auth_domain' => 'demo-project.firebaseapp.com',
            'app_id' => '1:123:web:abc',
        ]]);

        $this->get('/login')
            ->assertSee('data-api-key="demo-api-key"', false)
            ->assertSee('data-auth-domain="demo-project.firebaseapp.com"', false)
            ->assertSee('data-project-id="demo-project"', false)
            ->assertSee('data-app-id="1:123:web:abc"', false);
    }

    public function test_a_new_account_is_created_as_a_pending_reporter_and_signed_in(): void
    {
        $this->acceptToken('valid-token', $this->identity('uid-new', 'new@example.com', emailVerified: true));

        $this->post('/login', ['id_token' => 'valid-token'])->assertRedirect(route('reports.index'));

        $user = User::where('firebase_uid', 'uid-new')->firstOrFail();
        $this->assertSame('new@example.com', $user->email);
        $this->assertTrue($user->email_verified);
        $this->assertSame(UserRole::Reporter, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_existing_account_signs_in_and_its_email_and_verified_flag_are_refreshed(): void
    {
        // Stored as unverified, so the test shows that the flag comes from the
        // token (review R10; the factory's default is verified). Such accounts
        // exist from before every address had to be verified.
        $user = User::factory()->unverified()->create(['firebase_uid' => 'uid-1', 'email' => 'old@example.com']);
        $this->acceptToken('valid-token', $this->identity('uid-1', 'changed@example.com', emailVerified: true));

        $this->post('/login', ['id_token' => 'valid-token'])->assertRedirect(route('reports.index'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame('changed@example.com', $user->fresh()->email);
        $this->assertTrue($user->fresh()->email_verified);
        $this->assertSame(UserStatus::Approved, $user->fresh()->status);
    }

    public function test_an_unverified_email_address_is_refused_and_nothing_is_stored(): void
    {
        // Every account needs a verified address (decided 2026-12-06).
        $this->acceptToken('valid-token', $this->identity('uid-new', 'new@example.com', emailVerified: false));

        $this->from('/login')->post('/login', ['id_token' => 'valid-token'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Please verify your email address first: click the link we sent you, then sign in again.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_an_existing_account_with_an_unverified_address_is_refused_too(): void
    {
        // E.g. after a change of address in Firebase, which must be confirmed again.
        $user = User::factory()->facility()->create(['firebase_uid' => 'uid-staff', 'email' => 'staff@example.com']);
        $this->acceptToken('valid-token', $this->identity('uid-staff', 'new-address@example.com', emailVerified: false));

        $this->post('/login', ['id_token' => 'valid-token'])
            ->assertSessionHasErrors(['login' => 'Please verify your email address first: click the link we sent you, then sign in again.']);

        // Nothing about the account changed (review R10).
        $this->assertGuest();
        $user->refresh();
        $this->assertSame('staff@example.com', $user->email);
        $this->assertTrue($user->email_verified);
        $this->assertSame(UserRole::Facility, $user->role);
    }

    public function test_a_token_from_a_sign_in_older_than_five_minutes_is_refused(): void
    {
        // Review finding R12: the browser sends the token seconds after signing
        // in, so an older one may have been copied from somewhere else.
        $this->acceptToken('old-sign-in', $this->identity('uid-new', 'new@example.com', authTime: time() - 6 * 60));

        $this->from('/login')->post('/login', ['id_token' => 'old-sign-in'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'This sign-in has expired. Please sign in again.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_token_from_a_sign_in_four_minutes_ago_is_accepted(): void
    {
        // The counterpart: a slow hand-over within the five minutes still works.
        $this->acceptToken('recent-sign-in', $this->identity('uid-new', 'new@example.com', authTime: time() - 4 * 60));

        $this->post('/login', ['id_token' => 'recent-sign-in'])->assertRedirect(route('reports.index'));

        $this->assertAuthenticated();
    }

    public function test_a_facility_account_with_a_verified_email_keeps_its_role(): void
    {
        $user = User::factory()->facility()->create(['firebase_uid' => 'uid-staff']);
        $this->acceptToken('valid-token', $this->identity('uid-staff', 'staff@example.com', emailVerified: true));

        $this->post('/login', ['id_token' => 'valid-token']);

        $this->assertSame(UserRole::Facility, $user->fresh()->role);
    }

    public function test_the_session_id_changes_at_sign_in(): void
    {
        // Review finding R5: the test client sends no cookies by itself, so the
        // session cookie is sent back explicitly, as a browser would.
        $this->acceptToken('valid-token', $this->identity('uid-new', 'new@example.com', emailVerified: true));
        $cookie = config('session.cookie');
        $this->get('/login');
        $before = session()->getId();

        // Control: with that cookie, an ordinary request keeps the session ID.
        $this->withCookie($cookie, $before)->get('/login');
        $this->assertSame($before, session()->getId());

        // Signing in with the same cookie gives a new ID (no session fixation).
        $this->withCookie($cookie, $before)->post('/login', ['id_token' => 'valid-token']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_an_invalid_token_does_not_sign_in(): void
    {
        $this->mock(FirebaseTokenVerifier::class)
            ->shouldReceive('verify')->andThrow(new InvalidFirebaseToken('expired'));

        $this->from('/login')->post('/login', ['id_token' => 'old-token'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sign_in_fails_cleanly_when_firebase_is_unreachable(): void
    {
        $this->mock(FirebaseTokenVerifier::class)
            ->shouldReceive('verify')->andThrow(new RuntimeException('Could not load Firebase certificates'));

        $this->from('/login')->post('/login', ['id_token' => 'any-token'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_sign_in_shows_a_message_instead_of_an_error_page_when_google_is_unreachable(): void
    {
        // The real verifier this time, with Google unreachable (review finding R2).
        config(['services.firebase.project_id' => 'demo-project']);
        Http::fake([FirebaseTokenVerifier::CERTIFICATES_URL => Http::failedConnection()]);

        $this->from('/login')->post('/login', ['id_token' => 'any-token'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_a_token_is_required_and_the_page_says_so(): void
    {
        $this->mock(FirebaseTokenVerifier::class)->shouldNotReceive('verify');

        $this->from('/login')->post('/login', [])->assertSessionHasErrors('id_token');
        $this->assertGuest();

        // The page shows a plain message, not the validation text (review R8).
        $this->followingRedirects()->from('/login')->post('/login', [])
            ->assertSee('Sign-in failed. Please try again.')
            ->assertDontSee('id token');
    }

    public function test_a_new_firebase_account_with_an_email_already_in_use_is_refused(): void
    {
        // An older account still uses the address, e.g. after the Firebase
        // account was deleted and registered again (review finding R3).
        Log::spy();
        $old = User::factory()->facility()->create(['firebase_uid' => 'uid-old', 'email' => 'staff@example.com']);
        $this->acceptToken('valid-token', $this->identity('uid-new', 'staff@example.com', emailVerified: true));

        $this->from('/login')->post('/login', ['id_token' => 'valid-token'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'This email address is already linked to another account. Please contact the facility team.']);

        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('uid-old', $old->fresh()->firebase_uid);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message) => str_contains($message, 'already linked'));
    }

    public function test_signed_in_people_are_sent_from_the_sign_in_page_to_their_reports(): void
    {
        $this->actingAs(User::factory()->create())->get('/login')->assertRedirect(route('reports.index'));
    }

    public function test_sign_out_ends_the_session(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * Who a valid token belongs to. By default the sign-in happened a few
     * seconds ago, as when the browser hands the token over.
     */
    private function identity(string $uid, string $email, bool $emailVerified = true, ?int $authTime = null): FirebaseIdentity
    {
        return new FirebaseIdentity($uid, $email, $emailVerified, $authTime ?? time() - 5);
    }

    private function acceptToken(string $token, FirebaseIdentity $identity): void
    {
        $this->mock(FirebaseTokenVerifier::class)
            ->shouldReceive('verify')->with($token)->andReturn($identity);
    }
}
