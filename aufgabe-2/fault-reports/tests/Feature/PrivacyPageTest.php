<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The privacy notice and the links and short notices that lead to it
 * (finding D2, step 5b).
 */
class PrivacyPageTest extends TestCase
{
    use RefreshDatabase;

    private const NOT_SET = 'Not set in this copy of the app';

    public function test_everyone_can_read_the_privacy_notice(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('Privacy notice');
        $this->actingAs(User::factory()->pending()->create())->get('/privacy')->assertOk();
        $this->actingAs(User::factory()->create())->get('/privacy')->assertOk();
    }

    public function test_it_shows_who_is_responsible_and_the_deletion_date_from_the_configuration(): void
    {
        config([
            'privacy.controller' => 'Test Controller, Example Street 1, 12345 Example Town',
            'privacy.contact' => 'privacy@example.com',
            'privacy.delete_by' => '31 March 2027',
        ]);

        $this->get('/privacy')
            ->assertSee('Test Controller, Example Street 1, 12345 Example Town')
            ->assertSee('privacy@example.com')
            ->assertSee('31 March 2027')
            ->assertDontSee(self::NOT_SET)
            ->assertDontSee('a date that is not set');
    }

    public function test_without_configuration_it_says_the_details_are_not_set(): void
    {
        config(['privacy.controller' => null, 'privacy.contact' => null, 'privacy.delete_by' => null]);

        $page = $this->get('/privacy')->assertSee('<strong>a date that is not set in this copy of the app</strong>', false);
        // Controller and contact.
        $this->assertSame(2, substr_count($page->getContent(), self::NOT_SET));
    }

    public function test_it_covers_every_recipient_both_legal_bases_and_the_authority(): void
    {
        $this->get('/privacy')->assertSee([
            'Firebase Authentication', 'Cloud Run', 'Neon', 'Anthropic',
            'Art. 6(1)(b) GDPR', 'Art. 6(1)(f) GDPR', 'Art. 22 GDPR',
            'Der Landesbeauftragte für den Datenschutz und die Informationsfreiheit Baden-Württemberg',
        ]);
    }

    public function test_pages_link_to_it_before_and_after_signing_in(): void
    {
        $this->get('/login')->assertSee(route('privacy'), false);
        $this->actingAs(User::factory()->create())->get('/')->assertSee(route('privacy'), false);
    }

    public function test_the_registration_page_says_where_the_account_data_go(): void
    {
        $this->get('/register')
            ->assertSee('Your email address and password are managed by Google Firebase in the USA.');
    }
}
