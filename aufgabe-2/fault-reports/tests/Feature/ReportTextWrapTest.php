<?php

namespace Tests\Feature;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Long words without spaces wrap instead of running out of the card (U1 of
 * step 5b): the elements that show a report's text carry wrap-anywhere.
 */
class ReportTextWrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_title_location_and_description_wrap_long_words(): void
    {
        $reporter = User::factory()->create();
        $report = FaultReport::factory()->for($reporter)->create([
            'title' => 'TitleWord', 'location' => 'LocationWord', 'description' => 'DescriptionWord',
        ]);

        $detail = $this->actingAs($reporter)->get(route('reports.show', $report))->getContent();
        foreach (['TitleWord', 'LocationWord', 'DescriptionWord'] as $text) {
            $this->assertMatchesRegularExpression('/class="[^"]*\bwrap-anywhere\b[^"]*">'.$text.'</', $detail, "detail page: {$text}");
        }

        $list = $this->actingAs($reporter)->get('/')->getContent();
        foreach (['TitleWord', 'LocationWord'] as $text) {
            $this->assertMatchesRegularExpression('/class="[^"]*\bwrap-anywhere\b[^"]*">'.$text.'</', $list, "list: {$text}");
        }
    }
}
