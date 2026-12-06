<?php

namespace Tests\Feature;

use Dotenv\Dotenv;
use Tests\TestCase;

/**
 * Findings S3, S4, D4 and A3: a fresh copy of .env.example must start with
 * safe settings, so these fixes can't be undone unnoticed.
 */
class EnvExampleTest extends TestCase
{
    public function test_the_example_environment_uses_safe_defaults(): void
    {
        $values = Dotenv::parse(file_get_contents(base_path('.env.example')));

        $this->assertSame('production', $values['APP_ENV']);
        $this->assertSame('false', $values['APP_DEBUG']);
        $this->assertSame('true', $values['SESSION_ENCRYPT']);
        $this->assertSame('true', $values['SESSION_SECURE_COOKIE']);
        $this->assertSame('stderr', $values['LOG_CHANNEL']);
        $this->assertSame('', $values['ANTHROPIC_API_KEY']);
    }
}
