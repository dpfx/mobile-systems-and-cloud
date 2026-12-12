<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin area: artisan commands that set roles and statuses (the app has
 * no admin pages).
 */
class UserCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_role_facility_also_approves_the_account(): void
    {
        $user = User::factory()->pending()->create(['email' => 'staff@example.com']);

        $this->artisan('user:role', ['email' => 'staff@example.com', 'role' => 'facility'])->assertSuccessful();

        $user->refresh();
        $this->assertSame(UserRole::Facility, $user->role);
        $this->assertSame(UserStatus::Approved, $user->status);
    }

    public function test_user_role_refuses_facility_for_an_unverified_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'staff@example.com']);

        $this->artisan('user:role', ['email' => 'staff@example.com', 'role' => 'facility'])
            ->expectsOutputToContain('not verified')
            ->assertFailed();

        $this->assertSame(UserRole::Reporter, $user->fresh()->role);
    }

    public function test_user_role_refuses_unknown_roles_and_accounts(): void
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);

        $this->artisan('user:role', ['email' => 'staff@example.com', 'role' => 'admin'])->assertFailed();
        $this->artisan('user:role', ['email' => 'nobody@example.com', 'role' => 'facility'])->assertFailed();

        $this->assertSame(UserRole::Reporter, $user->fresh()->role);
    }

    public function test_user_status_can_block_an_approved_reporter(): void
    {
        $user = User::factory()->create(['email' => 'reporter@example.com']);

        $this->artisan('user:status', ['email' => 'reporter@example.com', 'status' => 'rejected'])->assertSuccessful();

        $this->assertSame(UserStatus::Rejected, $user->fresh()->status);
        $this->actingAs($user->fresh())->get('/')->assertRedirect(route('account.status'));
    }

    public function test_user_status_refuses_unknown_statuses(): void
    {
        $user = User::factory()->create(['email' => 'reporter@example.com']);

        $this->artisan('user:status', ['email' => 'reporter@example.com', 'status' => 'blocked'])->assertFailed();

        $this->assertSame(UserStatus::Approved, $user->fresh()->status);
    }
}
