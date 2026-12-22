<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\MarkdownToSpipPage;
use App\Support\Stats;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Livewire\Livewire;
use Tests\TestCase;

class MarkdownToSpipPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Clear the rate limiter before each test to avoid interference
        RateLimiter::clear('markdown-convert:'.request()->ip());

        // Isolate stats writes so tests don't pollute the real file
        Storage::fake('stats');
    }

    /**
     * Verifies that the Livewire component loads and shows the basic UI.
     */
    public function test_component_renders(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->assertStatus(200)
            ->assertSee('Markdown to SPIP')
            ->assertSee('Markdown')
            ->assertSee('SPIP');
    }

    /**
     * Verifies that markdown and spip properties are initialized to empty strings.
     */
    public function test_markdown_property_is_initialized(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->assertSet('markdown', '')
            ->assertSet('spip', '');
    }

    /**
     * Verifies that Markdown → SPIP conversion is triggered automatically on text change.
     */
    public function test_converts_markdown_to_spip_on_update(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '# Titre')
            ->assertSet('spip', '{{{Titre}}}');
    }

    /**
     * Verifies bold conversion (**text** → {{text}}).
     */
    public function test_converts_bold_text(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '**gras**')
            ->assertSet('spip', '{{gras}}');
    }

    /**
     * Verifies italic conversion (*text* → {text}).
     */
    public function test_converts_italic_text(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '*italique*')
            ->assertSet('spip', '{italique}');
    }

    /**
     * Verifies link conversion ([text](url) → [text->url]).
     */
    public function test_converts_links(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '[lien](https://example.com)')
            ->assertSet('spip', '[lien->https://example.com]');
    }

    /**
     * Verifies bullet list conversion (- item → -* item).
     */
    public function test_converts_lists(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '- item')
            ->assertSet('spip', '-* item');
    }

    /**
     * Verifies blockquote conversion (> text → <quote>text</quote>).
     */
    public function test_converts_blockquotes(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '> citation')
            ->assertSet('spip', '<quote>citation</quote>');
    }

    /**
     * Verifies that conversions happen in real time and each update fully replaces the previous one.
     */
    public function test_updates_in_real_time(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '# Premier')
            ->assertSet('spip', '{{{Premier}}}')
            ->set('markdown', '## Deuxième')
            ->assertSet('spip', '{{Deuxième}}');
    }

    /**
     * Verifies that empty input is handled correctly without error.
     */
    public function test_handles_empty_input(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '')
            ->assertSet('spip', '');
    }

    /**
     * Verifies that multiple Markdown formats are converted properly in a complex document.
     */
    public function test_handles_complex_markdown(): void
    {
        $markdown = "# Titre\n\n**Gras** et *italique*\n\n- Liste\n\n[Lien](https://spip.net)";
        $expectedSpip = "{{{Titre}}}\n\n{{Gras}} et {italique}\n\n-* Liste\n\n[Lien->https://spip.net]";

        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', $markdown)
            ->assertSet('spip', $expectedSpip);
    }

    /**
     * Verifies that text exceeding MAX_LENGTH (100,000 chars) is rejected with an error message.
     */
    public function test_rejects_text_exceeding_max_length(): void
    {
        $maxLength = MarkdownToSpipPage::MAX_LENGTH;
        $tooLongText = str_repeat('a', $maxLength + 1);

        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', '**gras**')
            ->set('markdown', $tooLongText)
            ->assertSet('error', __('messages.errors.too_long', ['max' => Number::format(MarkdownToSpipPage::MAX_LENGTH)]))
            ->assertSet('spip', '{{gras}}')
            ->assertSee('Texte trop long')
            ->set('markdown', '*italique*')
            ->assertSet('error', '')
            ->assertSet('spip', '{italique}');
    }

    /**
     * Verifies that text exactly at the max length is accepted without an error.
     */
    public function test_accepts_text_at_max_length(): void
    {
        $maxLength = MarkdownToSpipPage::MAX_LENGTH;
        $exactText = str_repeat('a', $maxLength);

        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', $exactText)
            ->assertDontSee('Texte trop long');
    }

    /**
     * Verifies that the rate limiter blocks excessive requests after MAX_ATTEMPTS per minute.
     */
    public function test_rate_limiter_blocks_excessive_requests(): void
    {
        for ($i = 0; $i < MarkdownToSpipPage::MAX_ATTEMPTS; $i++) {
            RateLimiter::increment('markdown-convert:127.0.0.1', 60);
        }

        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'Test')
            ->assertSet('spip', '')
            ->assertSee('Conversion en pause quelques secondes');
    }

    /**
     * Verifies that a blocked conversion tells the browser when to retry,
     * and that the retry converts the text once the window is over.
     */
    public function test_rate_limited_conversion_is_retried_once_the_window_is_over(): void
    {
        for ($i = 0; $i < MarkdownToSpipPage::MAX_ATTEMPTS; $i++) {
            RateLimiter::increment('markdown-convert:127.0.0.1', 60);
        }

        $component = Livewire::test(MarkdownToSpipPage::class);

        $component->set('markdown', '**gras**')
            ->assertDispatched(
                'rate-limited',
                fn (string $name, array $params) => $params['retryIn'] > 0 && $params['retryIn'] <= 60,
            );

        RateLimiter::clear('markdown-convert:127.0.0.1');

        $component->call('convert')
            ->assertSet('spip', '{{gras}}');
    }

    /**
     * Verifies inline code conversion (`code` → <code>code</code>).
     */
    public function test_converts_inline_code(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'Utiliser `echo` pour afficher')
            ->assertSet('spip', 'Utiliser <code>echo</code> pour afficher');
    }

    /**
     * Verifies code block conversion (``` → <cadre>...</cadre>).
     */
    public function test_converts_code_blocks(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', "```\ncode\n```")
            ->assertSet('spip', "<cadre>\ncode\n</cadre>");
    }

    /**
     * Verifies that trackConversion increments the "conversions" stat when markdown is non-empty.
     * The real trigger happens client-side via localStorage (Alpine).
     */
    public function test_track_conversion_increments_conversions(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'hello')
            ->call('trackConversion');

        $stats = Stats::read();
        $today = date('Y-m-d');

        $this->assertSame(1, $stats[$today]['conversions']);
    }

    /**
     * Verifies that trackConversion is a no-op when markdown is empty.
     */
    public function test_track_conversion_ignored_when_markdown_empty(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->call('trackConversion');

        $this->assertFalse(Storage::disk('stats')->exists('stats.json'));
    }

    /**
     * Verifies that countCopy is a no-op when markdown or spip is empty.
     */
    public function test_count_copy_ignored_when_empty(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->call('countCopy');

        $this->assertFalse(Storage::disk('stats')->exists('stats.json'));
    }

    /**
     * Verifies that countCopy increments copies and total_chars once per conversion,
     * for the length the server converted.
     */
    public function test_count_copy_counts_once_per_conversion(): void
    {
        $component = Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'bonjour');

        for ($i = 0; $i < 70; $i++) {
            $component->call('countCopy');
        }

        $stats = Stats::read();
        $today = date('Y-m-d');

        $this->assertSame(1, $stats[$today]['copies']);
        $this->assertSame(mb_strlen('bonjour'), $stats[$today]['total_chars']);
    }

    /**
     * Verifies that a new conversion makes the next copy count again.
     */
    public function test_count_copy_counts_again_after_a_new_conversion(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'bonjour')
            ->call('countCopy')
            ->set('markdown', 'bonsoir !')
            ->call('countCopy');

        $stats = Stats::read();
        $today = date('Y-m-d');

        $this->assertSame(2, $stats[$today]['copies']);
        $this->assertSame(mb_strlen('bonjour') + mb_strlen('bonsoir !'), $stats[$today]['total_chars']);
    }

    /**
     * Verifies that a client-supplied output, with no conversion behind it, is not counted.
     */
    public function test_count_copy_ignores_output_set_by_the_client(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('spip', 'x')
            ->call('countCopy');

        $this->assertFalse(Storage::disk('stats')->exists('stats.json'));
    }

    /**
     * Verifies that repeated trackConversion calls count a single conversion.
     */
    public function test_track_conversion_counts_once_per_conversion(): void
    {
        $component = Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'hello');

        for ($i = 0; $i < 30; $i++) {
            $component->call('trackConversion');
        }

        $stats = Stats::read();
        $today = date('Y-m-d');

        $this->assertSame(1, $stats[$today]['conversions']);
    }

    /**
     * Verifies that clearing the text drops the pending copy and conversion.
     */
    public function test_clearing_the_text_drops_pending_stats(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', 'bonjour')
            ->set('markdown', '')
            ->call('countCopy')
            ->call('trackConversion');

        $stats = Stats::read();
        $today = date('Y-m-d');

        $this->assertArrayNotHasKey('copies', $stats[$today]);
        $this->assertArrayNotHasKey('conversions', $stats[$today]);
    }

    /**
     * Verifies that a rejected text does not reach the shared stats file.
     */
    public function test_rejected_text_is_not_counted(): void
    {
        Livewire::test(MarkdownToSpipPage::class)
            ->set('markdown', str_repeat('a', MarkdownToSpipPage::MAX_LENGTH + 1));

        $this->assertFalse(Storage::disk('stats')->exists('stats.json'));
    }
}
