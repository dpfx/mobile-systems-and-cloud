<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * The notices on the report form: what to do in an emergency and that the
 * AI's suggestion can be wrong (finding K3), and where a click on "Suggest
 * priority" sends the text (finding D2).
 */
class ReportFormNoticesTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_the_form_shows_the_emergency_notice(bool $aiEnabled): void
    {
        Setting::setAiEnabled($aiEnabled);

        $this->actingAs(User::factory()->create())->get('/reports/create')
            ->assertSee('get to safety and call <strong>112</strong>', false)
            ->assertSee('This form is not an emergency channel.');
    }

    public function test_while_the_ai_is_off_the_form_does_not_mention_its_suggestion(): void
    {
        // Review R4 of step 5a: the sentence belongs to the AI button.
        Setting::setAiEnabled(false);

        $this->actingAs(User::factory()->create())->get('/reports/create')
            ->assertDontSee("The AI's suggestion can be wrong", false)
            ->assertDontSee('to Anthropic');
    }

    public function test_while_the_ai_is_on_the_form_says_its_suggestion_can_be_wrong_and_where_the_text_goes(): void
    {
        Setting::setAiEnabled(true);

        // Not escaped: the apostrophe is part of the template, not of data.
        $this->actingAs(User::factory()->create())->get('/reports/create')
            ->assertSee("The AI's suggestion can be wrong; check it before you keep it.", false)
            // Finding D2: what a click sends, and where to, with the link (step 5b, review R14 and R16).
            ->assertSee('A click sends title, location and description to Anthropic, outside the EU')
            ->assertSee('(<a href="'.route('privacy').'"', false);
    }
}
