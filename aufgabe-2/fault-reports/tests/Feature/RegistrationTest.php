<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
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
            ->assertSeeInOrder(['older@example.com', 'newer@example.com'])
            ->assertDontSee('approved@example.com')
            ->assertDontSee('rejected@example.com');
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

    public function test_a_decided_registration_cannot_be_decided_again(): void
    {
        // E.g. a colleague rejected it a moment earlier.
        $account = User::factory()->rejected()->create();

        $this->actingAs(User::factory()->facility()->create())->post(route('registrations.approve', $account))
            ->assertForbidden()
            ->assertSee('This registration has already been decided.');

        $this->assertSame(UserStatus::Rejected, $account->fresh()->status);
    }

    public function test_reporters_cannot_approve_anyone(): void
    {
        $account = User::factory()->pending()->create();

        $this->actingAs(User::factory()->create())->post(route('registrations.approve', $account))->assertForbidden();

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
