<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * The kill switch for the AI suggestion (decision 5c): php artisan ai:on and
 * ai:off, stored in the database.
 */
class AiSwitchTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_copy_starts_with_the_ai_switched_off(): void
    {
        $this->assertFalse(Setting::aiEnabled());
    }

    public function test_the_commands_switch_the_ai_on_and_off_and_log_it(): void
    {
        Log::spy();

        $this->artisan('ai:on')->expectsOutput('AI suggestions are on.')->assertSuccessful();
        $this->assertTrue(Setting::aiEnabled());

        $this->artisan('ai:off')->expectsOutput('AI suggestions are off.')->assertSuccessful();
        $this->assertFalse(Setting::aiEnabled());

        Log::shouldHaveReceived('info')->with('AI suggestions switched on');
        Log::shouldHaveReceived('info')->with('AI suggestions switched off');
    }
}
