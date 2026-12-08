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

    private const NOT_SET = 'Not configured.';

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
            ->assertDontSee('a date that is not configured');
    }

    public function test_without_configuration_it_says_the_details_are_not_set(): void
    {
        config(['privacy.controller' => null, 'privacy.contact' => null, 'privacy.delete_by' => null]);

        $page = $this->get('/privacy')->assertSee('<strong>a date that is not configured</strong>', false);
        // Controller and contact.
        $this->assertSame(2, substr_count($page->getContent(), self::NOT_SET));
    }

    public function test_values_of_only_spaces_count_as_not_configured(): void
    {
        // Review R11 of step 5b: filled(), not just a non-empty string.
        config(['privacy.controller' => '   ', 'privacy.contact' => '   ', 'privacy.delete_by' => '   ']);

        $this->assertSame(2, substr_count($this->get('/privacy')->getContent(), self::NOT_SET));
    }

    public function test_configured_values_are_shown_as_text_not_html(): void
    {
        // Review R14 of step 5b.
        config(['privacy.controller' => '<b>Bold</b>']);

        $this->get('/privacy')
            ->assertSee('&lt;b&gt;Bold&lt;/b&gt;', false)
            ->assertDontSee('<b>Bold</b>', false);
    }

    public function test_the_cookie_and_session_lifetime_follow_the_configuration(): void
    {
        // Review R12 of step 5b: SESSION_LIFETIME, in minutes.
        config(['session.lifetime' => 30]);

        $this->get('/privacy')
            ->assertSee('one cookie, for 30 minutes')
            ->assertSee('they expire 30 minutes after your last request');
    }

    public function test_it_covers_every_recipient_both_legal_bases_and_the_authority(): void
    {
        $this->get('/privacy')->assertSee([
            'Firebase Authentication', 'Cloud Run', 'Cloud Logging', 'Neon', 'Anthropic',
            'Art. 6(1)(b) GDPR', 'Art. 6(1)(f) GDPR', 'Art. 22 GDPR',
            // Review R1 and R8 of step 5b.
            'adequacy decision on 10 July 2023', 'standard contractual clauses',
            'Der Landesbeauftragte für den Datenschutz und die Informationsfreiheit Baden-Württemberg',
        ]);
    }

    public function test_it_names_the_one_cookie_and_firebases_browser_storage(): void
    {
        // Part E, decision (a): the XSRF-TOKEN cookie is gone (it was named
        // here after review R2 of step 5b); the session cookie is set on every
        // page; Firebase's record in the browser is named (§ 25 TDDDG: inform).
        $this->get('/privacy')
            ->assertSee('The app sets it on every page, also before you sign in.')
            ->assertSee('firebase-heartbeat-database')
            // Review R1 of the Part E code step and fact-check F2 of the Part E
            // docs: Firebase's code sends the stored entries to Google with the
            // next Auth request and then deletes them (installed SDK).
            ->assertSee('stored entries to Google with the next sign-in, registration or password-reset request and then')
            ->assertSee('deletes them; the database itself stays in your browser.')
            ->assertDontSee('This app doesn')
            ->assertDontSee('XSRF-TOKEN');
    }

    public function test_it_says_where_the_logs_are_kept_and_what_the_request_logs_record(): void
    {
        // Step 6c: the logs go to a log bucket in europe-west1 (checked on the
        // deployed service), and Cloud Run's request log also records the
        // address requested and the referring page. The same terms for the logs
        // in every section, also for how long they are kept (reviews R5, R6).
        $this->get('/privacy')
            ->assertSee('own log lines in Belgium (EU)')
            ->assertSee('the address requested and the method, the page you came from (if your browser sends it)')
            ->assertSee('the size and duration of the request')
            ->assertSee('own log lines:</strong> 30 days', false)
            ->assertDontSee('worldwide log storage')
            ->assertDontSee('Hosting logs');
    }

    public function test_pages_link_to_it_before_and_after_signing_in(): void
    {
        $this->get('/login')->assertSee(route('privacy'), false);
        $this->actingAs(User::factory()->create())->get('/')->assertSee(route('privacy'), false);
    }

    public function test_the_registration_page_says_where_the_account_data_go(): void
    {
        // Before the form, where the data are entered (review R15 of step 5b).
        $this->get('/register')
            ->assertSeeInOrder(['Your email address and password are managed by Google Firebase in the USA.', 'id="credentials"'], false);
    }
}
