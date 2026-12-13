<?php

namespace Tests\Feature;

use App\Models\FaultReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The rules for a report's text (decision 4a, step 3 review R5): the same
 * lengths and allowed characters for the AI suggestion and for saving, and the
 * same lengths in the form. The AI stays switched off here: the suggestion
 * route checks the text before the kill switch.
 */
class ReportInputTest extends TestCase
{
    use RefreshDatabase;

    private const REPORT = ['title' => 'Water dripping', 'location' => 'Building C, Room 2.14', 'description' => 'Water drips onto a shelf.'];

    /**
     * @return array<string, array{string, int}>
     */
    public static function lengthLimits(): array
    {
        return [
            'title' => ['title', FaultReport::MAX_TITLE_LENGTH],
            'location' => ['location', FaultReport::MAX_LOCATION_LENGTH],
            'description' => ['description', FaultReport::MAX_DESCRIPTION_LENGTH],
        ];
    }

    #[DataProvider('lengthLimits')]
    public function test_a_text_at_the_limit_is_saved_and_one_character_more_is_refused(string $field, int $max): void
    {
        // "ä" takes two bytes: the limit counts characters.
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'low', $field => str_repeat('ä', $max)])
            ->assertSessionHasNoErrors();
        $this->actingAs($reporter)->post('/reports', [...self::REPORT, 'reported_priority' => 'low', $field => str_repeat('ä', $max + 1)])
            ->assertSessionHasErrors($field);

        $this->assertSame(str_repeat('ä', $max), FaultReport::sole()->{$field});
    }

    #[DataProvider('lengthLimits')]
    public function test_the_suggestion_checks_the_same_lengths(string $field, int $max): void
    {
        $reporter = User::factory()->create();

        // Valid text: on to the kill switch, which answers "not available".
        $this->actingAs($reporter)->post('/reports/suggest', [...self::REPORT, $field => str_repeat('ä', $max)])
            ->assertSessionDoesntHaveErrors($field)
            ->assertSessionHasErrors('suggestion');
        $this->actingAs($reporter)->post('/reports/suggest', [...self::REPORT, $field => str_repeat('ä', $max + 1)])
            ->assertSessionHasErrors($field);
    }

    public function test_the_form_limits_the_lengths_like_the_server(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/reports/create')->getContent();

        foreach (self::lengthLimits() as [$field, $max]) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"[^>]*maxlength="'.$max.'"/', $html, $field);
        }
    }

    /**
     * Each in the middle of a text: before validation, Laravel trims
     * whitespace and NUL bytes at the ends (TrimStrings).
     *
     * @return array<string, array{string}>
     */
    public static function forbiddenCharacters(): array
    {
        return [
            'NUL byte' => ["Water\0dripping"],
            'escape' => ["Water\x1Bdripping"],
            'delete' => ["Water\x7Fdripping"],
            'C1 control character U+0085' => ["Water\u{85}dripping"],
            'invalid UTF-8' => ["Water\xFFdripping"],
        ];
    }

    #[DataProvider('forbiddenCharacters')]
    public function test_control_characters_and_invalid_utf8_are_refused_on_both_routes(string $text): void
    {
        $reporter = User::factory()->create();

        foreach (['/reports/suggest', '/reports'] as $route) {
            foreach (['title', 'location', 'description'] as $field) {
                $this->actingAs($reporter)->post($route, [...self::REPORT, 'reported_priority' => 'low', $field => $text])
                    ->assertRedirect()
                    ->assertSessionHasErrors([$field => "The {$field} contains characters that are not allowed."]);
            }
        }

        $this->assertSame(0, FaultReport::count());
        // The form still opens (no error page), with the rest of what was typed.
        $this->actingAs($reporter)->get('/reports/create')->assertOk()->assertSee('Building C, Room 2.14');
    }

    public function test_line_breaks_tabs_emoji_and_other_languages_are_allowed(): void
    {
        $text = [
            'title' => 'Leak 💧 in Gebäude B – Raum 1.21',
            'location' => 'Bâtiment C, salle 2.14 👨‍👩‍👧',
            'description' => "First line\r\nSecond line\rThird line\n\tIndented line",
        ];

        $this->actingAs(User::factory()->create())->post('/reports', [...$text, 'reported_priority' => 'low'])
            ->assertSessionHasNoErrors();

        $report = FaultReport::sole();
        $this->assertSame($text['title'], $report->title);
        $this->assertSame($text['location'], $report->location);
        // Every line break is saved as LF (review E1 of step 4).
        $this->assertSame("First line\nSecond line\nThird line\n\tIndented line", $report->description);
    }

    public function test_a_line_break_counts_as_one_character_like_in_the_form(): void
    {
        // Review E1 of step 4: 11 lines of 90 characters and 10 line breaks
        // are 1,000 characters for the form, but arrive with CR LF (1,010).
        $lines = array_fill(0, 11, str_repeat('x', 90));

        $this->actingAs(User::factory()->create())
            ->post('/reports', [...self::REPORT, 'reported_priority' => 'low', 'description' => implode("\r\n", $lines)])
            ->assertSessionHasNoErrors();

        $this->assertSame(implode("\n", $lines), FaultReport::sole()->description);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formRoutes(): array
    {
        return [
            'save' => ['/reports'],
            'suggest' => ['/reports/suggest'],
        ];
    }

    #[DataProvider('formRoutes')]
    public function test_texts_sent_as_arrays_are_refused_and_the_form_still_opens(string $route): void
    {
        // PHPStan finding cast.string (Task 3): a crafted request can send a
        // field as an array (title[]=x). Validation refuses it and Laravel
        // keeps the input for the form, which then gave a 500 error page.
        $reporter = User::factory()->create();

        $this->actingAs($reporter)->from('/reports/create')
            ->post($route, ['title' => ['x'], 'location' => ['y'], 'description' => ['z'], 'reported_priority' => 'low'])
            ->assertRedirect('/reports/create');

        // The browser follows the redirect: the form opens with the errors
        // and the three fields empty. (The errors are checked on the page:
        // assertSessionHasErrors() before the next request would leave that
        // request an empty error bag in a test with the JSON session.)
        $response = $this->actingAs($reporter)->get('/reports/create')
            ->assertOk()
            ->assertSeeInOrder([
                'The title field must be a string.',
                'The location field must be a string.',
                'The description field must be a string.',
            ]);
        $html = $response->getContent();
        foreach (['title', 'location'] as $field) {
            $this->assertMatchesRegularExpression('/<input id="'.$field.'"[^>]*value=""/', $html, $field);
        }
        $this->assertMatchesRegularExpression('/<textarea id="description"[^>]*><\/textarea>/', $html);
        $this->assertSame(0, FaultReport::count());
    }
}
