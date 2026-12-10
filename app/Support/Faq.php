<?php

declare(strict_types=1);

namespace App\Support;

use App\Livewire\MarkdownToSpipPage;
use Illuminate\Support\Number;

/**
 * Questions shown on the guide and carried by its FAQPage structured data.
 */
final class Faq
{
    /**
     * @return list<array{
     *     q: string,
     *     a: string,
     *     link?: array{label: string, url: string}
     * }>
     */
    public static function all(): array
    {
        /** @var list<array{q: string, a: string, link?: array{label: string, url: string}}> $faqs */
        $faqs = trans('messages.seo.faqs');

        $max = (string) Number::format(MarkdownToSpipPage::MAX_LENGTH);

        return array_map(function (array $faq) use ($max): array {
            $faq['a'] = str_replace(':max', $max, $faq['a']);

            return $faq;
        }, $faqs);
    }
}
