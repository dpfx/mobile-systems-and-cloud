<?php

namespace Tests\Feature;

use App\Models\FaultReport;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\FakesClaude;
use Tests\TestCase;

/**
 * Long words without spaces wrap instead of running out of the card (U1 and
 * review R13 of step 5b): the elements that show such text carry
 * wrap-anywhere. The tests check the class in the HTML, not the look: that
 * Tailwind builds the class was checked in the built CSS, and the look in a
 * browser. The pattern expects the text right after the opening tag.
 */
class ReportTextWrapTest extends TestCase
{
    use FakesClaude;
    use RefreshDatabase;

    private const WRAPS = '/class="[^"]*\bwrap-anywhere\b[^"]*">\s*%s\s*</';

    public function test_title_location_and_description_wrap_long_words(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create([
            'title' => 'TitleWord', 'location' => 'LocationWord', 'description' => 'DescriptionWord',
        ]);

        $detail = $this->actingAs($reporter)->get(route('reports.show', $report))->getContent();
        foreach (['TitleWord', 'LocationWord', 'DescriptionWord'] as $text) {
            $this->assertMatchesRegularExpression(sprintf(self::WRAPS, $text), $detail, "detail page: {$text}");
        }

        $list = $this->actingAs($reporter)->get('/')->getContent();
        foreach (['TitleWord', 'LocationWord'] as $text) {
            $this->assertMatchesRegularExpression(sprintf(self::WRAPS, $text), $list, "list: {$text}");
        }
    }

    public function test_the_ai_reason_and_status_messages_wrap_long_words(): void
    {
        // Review R13 of step 5b: the AI's reason (on the form and the detail
        // page) and the green status message, which can contain an email.
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create(['ai_priority' => 'high', 'ai_reason' => 'SavedReasonWord']);
        $this->assertMatchesRegularExpression(
            sprintf(self::WRAPS, 'SavedReasonWord'),
            $this->actingAs($reporter)->get(route('reports.show', $report))->getContent(),
        );

        Setting::setAiEnabled(true);
        $this->fakeClaude([$this->claudeSuggestion('high', 'SuggestedReasonWord')]);
        $this->actingAs($reporter)->post('/reports/suggest', ['title' => 'T', 'location' => 'L', 'description' => 'D']);
        $this->assertMatchesRegularExpression(
            sprintf(self::WRAPS, 'SuggestedReasonWord'),
            $this->actingAs($reporter)->get('/reports/create')->getContent(),
        );

        $this->assertMatchesRegularExpression(
            sprintf(self::WRAPS, 'StatusWord'),
            $this->actingAs($reporter)->withSession(['status' => 'StatusWord'])->get('/')->getContent(),
        );
    }
}
