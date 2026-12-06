<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\RegistrationController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * The facility team approves or rejects new registrations in the app (step 2c).
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_facility_team_sees_the_waiting_registrations_oldest_first(): void
    {
        User::factory()->pending()->create(['email' => 'newer@example.com', 'created_at' => now()->subHour()]);
        User::factory()->pending()->create(['email' => 'older@example.com', 'created_at' => now()->subDay()]);
        User::factory()->create(['email' => 'approved@example.com']);
        User::factory()->rejected()->create(['email' => 'rejected@example.com']);

        $this->actingAs(User::factory()->facility()->create())->get('/registrations')
            ->assertOk()
            ->assertSeeInOrder(['older@example.com', 'Waiting since', 'newer@example.com'])
            ->assertDontSee('approved@example.com')
            ->assertDontSee('rejected@example.com');
    }

    public function test_a_pending_facility_team_account_is_not_listed_and_cannot_be_approved(): void
    {
        // Review R1: e.g. a facility member set back to pending with artisan.
        // Giving such an account access again is the operator's decision.
        $staff = User::factory()->facility()->pending()->create(['email' => 'staff@example.com']);
        $facility = User::factory()->facility()->create();

        $this->actingAs($facility)->get('/registrations')
            ->assertDontSee('staff@example.com')
            ->assertSee('Registrations (0)');

        $this->actingAs($facility)->post(route('registrations.approve', $staff))
            ->assertForbidden()
            ->assertSee('Facility-team accounts are managed by the operator, not in this list.');

        $this->assertSame(UserStatus::Pending, $staff->fresh()->status);
    }

    public function test_the_header_shows_the_number_waiting_to_the_facility_team_only(): void
    {
        User::factory()->pending()->count(2)->create();

        $this->actingAs(User::factory()->facility()->create())->get('/')->assertSee('Registrations (2)');
        $this->actingAs(User::factory()->create())->get('/')->assertDontSee('Registrations');
    }

    public function test_reporters_cannot_open_the_list(): void
    {
        $this->actingAs(User::factory()->create())->get('/registrations')->assertForbidden();
    }

    public function test_the_facility_team_approves_a_registration(): void
    {
        Log::spy();
        $facility = User::factory()->facility()->create();
        $account = User::factory()->pending()->create(['email' => 'new@example.com']);

        $this->actingAs($facility)->post(route('registrations.approve', $account))
            ->assertRedirect(route('registrations.index'))
            ->assertSessionHas('status', 'new@example.com: registration approved.');

        $this->assertSame(UserStatus::Approved, $account->fresh()->status);
        $this->assertSame(UserRole::Reporter, $account->fresh()->role);

        // One log line with IDs only: no email address.
        Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'Registration decided'
            && $context === ['status' => 'approved', 'account_id' => $account->id, 'by_user_id' => $facility->id]);
    }

    public function test_the_facility_team_rejects_a_registration(): void
    {
        $account = User::factory()->pending()->create(['email' => 'new@example.com']);

        $this->actingAs(User::factory()->facility()->create())->post(route('registrations.reject', $account))
            ->assertRedirect(route('registrations.index'))
            ->assertSessionHas('status', 'new@example.com: registration rejected.');

        $this->assertSame(UserStatus::Rejected, $account->fresh()->status);
    }

    public function test_a_decision_made_in_the_meantime_is_not_overwritten(): void
    {
        // Review R2: two colleagues click at the same moment. Both requests
        // loaded the account while it was pending; the second must not
        // overwrite the first decision. The controller is called directly with
        // such an out-of-date account, because two HTTP requests in a test run
        // one after the other.
        $facility = User::factory()->facility()->create();
        $account = User::factory()->pending()->create();
        $outOfDate = User::find($account->id);
        $account->forceFill(['status' => UserStatus::Rejected])->save();

        $this->actingAs($facility);
        $request = Request::create('/registrations/'.$account->id.'/approve', 'POST');
        $request->setUserResolver(fn () => $facility);
        try {
            app(RegistrationController::class)->approve($request, $outOfDate);
            $this->fail('The out-of-date decision was saved.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
            $this->assertSame('This registration has already been decided.', $e->getMessage());
        }

        $this->assertSame(UserStatus::Rejected, $account->fresh()->status);
    }

    public function test_an_approved_account_cannot_be_rejected_in_the_list(): void
    {
        $account = User::factory()->create();

        $this->actingAs(User::factory()->facility()->create())->post(route('registrations.reject', $account))
            ->assertForbidden();

        $this->assertSame(UserStatus::Approved, $account->fresh()->status);
    }

    public function test_a_decided_registration_cannot_be_decided_again(): void
    {
        // E.g. a colleague rejected it a moment earlier.
        $account = User::factory()->rejected()->create();

        $this->actingAs(User::factory()->facility()->create())->post(route('registrations.approve', $account))
            ->assertForbidden()
            ->assertSee('This registration has already been decided.');

        $this->assertSame(UserStatus::Rejected, $account->fresh()->status);
    }

    public function test_reporters_cannot_approve_or_reject_anyone(): void
    {
        $account = User::factory()->pending()->create();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post(route('registrations.approve', $account))->assertForbidden();
        $this->actingAs($reporter)->post(route('registrations.reject', $account))->assertForbidden();

        $this->assertSame(UserStatus::Pending, $account->fresh()->status);
    }

    public function test_reporters_get_the_same_answer_for_existing_and_missing_accounts(): void
    {
        // Review R3: the routes don't tell which account IDs exist.
        $account = User::factory()->pending()->create();
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post(route('registrations.approve', $account))->assertForbidden();
        $this->actingAs($reporter)->post(route('registrations.approve', $account->id + 1000))->assertForbidden();
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $account = User::factory()->pending()->create();

        $this->get('/registrations')->assertRedirect(route('login'));
        $this->post(route('registrations.approve', $account))->assertRedirect(route('login'));

        $this->assertSame(UserStatus::Pending, $account->fresh()->status);
    }

    public function test_a_rejected_account_cannot_approve_anyone(): void
    {
        // The status page, as for pending accounts: since review R1 of step 4,
        // "approved" runs before {account} is looked up (bootstrap/app.php).
        $account = User::factory()->pending()->create();

        $this->actingAs(User::factory()->rejected()->create())->post(route('registrations.approve', $account))
            ->assertRedirect(route('account.status'));

        $this->assertSame(UserStatus::Pending, $account->fresh()->status);
    }

    public function test_a_pending_account_cannot_approve_itself(): void
    {
        // Even with the facility role, a pending account only sees its status page.
        $pending = User::factory()->facility()->pending()->create();

        $this->actingAs($pending)->post(route('registrations.approve', $pending))
            ->assertRedirect(route('account.status'));

        $this->assertSame(UserStatus::Pending, $pending->fresh()->status);
    }
}
