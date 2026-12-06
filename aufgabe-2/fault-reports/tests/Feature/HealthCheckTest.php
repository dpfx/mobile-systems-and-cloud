<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Finding A3: /up reports whether the app can reach its database.
 */
class HealthCheckTest extends TestCase
{
    public function test_up_is_ok_when_the_database_answers(): void
    {
        $this->getJson('/up')->assertOk()->assertJson(['status' => 'up']);
    }

    public function test_up_fails_when_the_database_is_unreachable(): void
    {
        // Without debug mode, Laravel turns a failed check into status 500
        // instead of showing the error.
        config(['app.debug' => false]);

        // Point the connection at a port where no database listens.
        config(['database.connections.pgsql.port' => 1]);
        DB::purge('pgsql');

        $this->getJson('/up')->assertStatus(500)->assertJson(['status' => 'down']);
    }
}
