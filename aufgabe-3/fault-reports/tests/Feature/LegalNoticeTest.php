<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The legal notice (Impressum) under § 18(1) Medienstaatsvertrag: name and
 * address, reachable from every page and not only after signing in (Part E,
 * decision (c2); research.md topic 14).
 */
class LegalNoticeTest extends TestCase
{
    use RefreshDatabase;

    public function test_everyone_can_read_the_legal_notice(): void
    {
        $this->get('/legal-notice')
            ->assertOk()
            ->assertSee('Legal notice (Impressum)')
            ->assertSee('§ 18(1) Medienstaatsvertrag (MStV)');
        $this->actingAs(User::factory()->pending()->create())->get('/legal-notice')->assertOk();
        $this->actingAs(User::factory()->create())->get('/legal-notice')->assertOk();
    }

    public function test_it_shows_the_name_and_address_from_the_configuration(): void
    {
        // The same setting as the privacy notice's "Controller".
        config(['privacy.controller' => "Test Provider\nExample Street 1\n12345 Example Town"]);

        $this->get('/legal-notice')
            ->assertSeeInOrder(['Test Provider', 'Example Street 1', '12345 Example Town'])
            ->assertDontSee('Not configured.');
    }

    public function test_without_configuration_it_says_the_details_are_not_set(): void
    {
        config(['privacy.controller' => '   ']);

        $this->get('/legal-notice')->assertSee('Not configured.');
    }

    public function test_every_page_links_to_it_also_before_signing_in(): void
    {
        // Labelled "Impressum", as the state media authorities recommend
        // (review R8 of the Part E code step).
        $link = 'href="'.route('legal-notice').'" class="text-blue-700 hover:underline">Legal notice (Impressum)</a>';
        foreach (['/login', '/register', '/forgot-password', '/privacy', '/legal-notice'] as $page) {
            $this->get($page)->assertSee($link, false);
        }
        $this->actingAs(User::factory()->create())->get('/')->assertSee($link, false);
    }

    public function test_error_pages_link_to_the_privacy_and_legal_notices_too(): void
    {
        // Review R2 of the Part E code step: the error pages have their own
        // layout, without the app's footer.
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('href="'.url('/privacy').'"', false)
            ->assertSee('href="'.url('/legal-notice').'" class="text-blue-700 hover:underline">Legal notice (Impressum)</a>', false);
    }
}
