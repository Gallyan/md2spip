<?php

namespace App\Livewire;

use App\Support\MarkdownToSpipConverter;
use App\Support\Stats;
use App\Support\StatsCounter;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Number;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Livewire component for the main Markdown-to-SPIP conversion page.
 *
 * Converts on every change, within a size limit (MAX_LENGTH characters)
 * and a per-IP rate limit (MAX_ATTEMPTS conversions per minute).
 */
#[Layout('components.layouts.app')]
class MarkdownToSpipPage extends Component
{
    public const MAX_LENGTH = 100000; // Characters, not bytes

    public const MAX_ATTEMPTS = 200; // Requests per minute

    public const STORAGE_RETENTION_DAYS = 7; // Draft kept in the browser after the last edit

    public string $markdown = '';

    public string $spip = '';

    /**
     * Why the last change was not converted; the previous SPIP output is kept.
     */
    public string $error = '';

    /**
     * Triggered automatically on every Markdown text change.
     */
    public function updatedMarkdown(): void
    {
        $this->convert();
    }

    /**
     * Checks text size and rate limit before performing the conversion.
     * Also called by the browser once a rate-limit window is over.
     */
    public function convert(): void
    {
        if (mb_strlen($this->markdown) > self::MAX_LENGTH) {
            $this->error = __('messages.errors.too_long', [
                'max' => (string) Number::format(self::MAX_LENGTH),
            ]);

            return;
        }

        if (! $this->allow('markdown-convert', self::MAX_ATTEMPTS)) {
            $this->error = __('messages.home.rate_limited');
            $this->dispatch(
                'rate-limited',
                retryIn: RateLimiter::availableIn($this->limiterKey('markdown-convert')),
            );

            return;
        }

        $this->countSession();

        $this->spip = MarkdownToSpipConverter::convert($this->markdown);
        $this->error = '';

        $this->rememberConversion();
    }

    /**
     * Called when the user clicks the Copy button.
     * Records one copy per conversion, for the length the server converted.
     */
    public function countCopy(): void
    {
        $chars = session()->get('pending_copy_chars');

        if (! is_int($chars)) {
            return;
        }

        if (! $this->allow('count-copy', 60)) {
            return;
        }

        session()->forget('pending_copy_chars');

        Stats::increment(StatsCounter::Copies);
        Stats::increment(StatsCounter::TotalChars, $chars);
    }

    /**
     * Called once from the client side (via localStorage) on the first keystroke.
     * Only a conversion the server actually performed can be counted.
     */
    public function trackConversion(): void
    {
        if (! session()->has('pending_conversion')) {
            return;
        }

        if (! $this->allow('track-conv', 20)) {
            return;
        }

        session()->forget('pending_conversion');

        Stats::increment(StatsCounter::Conversions);
    }

    /**
     * Count the session once, after the size and rate-limit gates.
     */
    private function countSession(): void
    {
        if (session()->has('stats_counted')) {
            return;
        }

        Stats::increment(StatsCounter::Sessions);
        session()->put('stats_counted', true);
    }

    /**
     * Keep what the server converted, so the stats actions account for real
     * conversions rather than for values the client sends.
     */
    private function rememberConversion(): void
    {
        if ($this->markdown === '') {
            session()->forget(['pending_copy_chars', 'pending_conversion']);

            return;
        }

        session()->put('pending_copy_chars', mb_strlen($this->markdown));
        session()->put('pending_conversion', true);
    }

    /**
     * Record one attempt for the caller's IP and tell whether it stays under the
     * given per-minute quota.
     */
    private function allow(string $action, int $maxAttempts): bool
    {
        $key = $this->limiterKey($action);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return false;
        }

        RateLimiter::increment($key, 60);

        return true;
    }

    private function limiterKey(string $action): string
    {
        return $action.':'.request()->ip();
    }

    /**
     * Render the Livewire component view.
     *
     * @return View Livewire view of the conversion page
     */
    public function render(): View
    {
        return view('livewire.markdown-to-spip-page');
    }
}
