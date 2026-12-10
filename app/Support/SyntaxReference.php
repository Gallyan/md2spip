<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Markdown → SPIP correspondences shown to users, in the help modal
 * (essentials) and on the guide page (groups).
 */
final class SyntaxReference
{
    /**
     * @return list<array{
     *     md: string,
     *     spip: string
     * }>
     */
    public static function essentials(): array
    {
        $w = self::words();

        return [
            ['md' => "# {$w['title']}", 'spip' => "{{{{$w['title']}}}}"],
            ['md' => "## {$w['subtitle']}", 'spip' => "{{{$w['subtitle']}}}"],
            ['md' => "**{$w['bold']}**", 'spip' => "{{{$w['bold']}}}"],
            ['md' => "*{$w['italic']}*", 'spip' => "{{$w['italic']}}"],
            ['md' => "[{$w['link']}](url)", 'spip' => "[{$w['link']}->url]"],
            ['md' => "- {$w['item']}", 'spip' => "-* {$w['item']}"],
            ['md' => "1. {$w['item']}", 'spip' => "-# {$w['item']}"],
            ['md' => '---', 'spip' => '----'],
            ['md' => "`{$w['code']}`", 'spip' => "<code>{$w['code']}</code>"],
            ['md' => "> {$w['quote']}", 'spip' => "<quote>{$w['quote']}</quote>"],
            ['md' => "{$w['text']}[^1]", 'spip' => "{$w['text']}[[{$w['note']}]]"],
        ];
    }

    /**
     * Every supported syntax for the guide, grouped by family. Each row lists
     * the Markdown variants that give the same SPIP output.
     *
     * @return array<string, list<array{
     *     md: list<string>,
     *     spip: string
     * }>>
     */
    public static function groups(): array
    {
        $w = self::words();

        return [
            'headings' => [
                ['md' => ["# {$w['title']}"], 'spip' => "{{{{$w['title']}}}}"],
                ['md' => ["## {$w['subtitle']}", "### {$w['subtitle']}"], 'spip' => "{{{$w['subtitle']}}}"],
            ],
            'emphasis' => [
                ['md' => ["**{$w['bold']}**", "__{$w['bold']}__"], 'spip' => "{{{$w['bold']}}}"],
                ['md' => ["*{$w['italic']}*", "_{$w['italic']}_"], 'spip' => "{{$w['italic']}}"],
                ['md' => ["***{$w['bold']}***"], 'spip' => "{{ { {$w['bold']} } }}"],
                ['md' => ["~~{$w['strike']}~~"], 'spip' => "<del>{$w['strike']}</del>"],
            ],
            'links' => [
                ['md' => ["[{$w['link']}](url)"], 'spip' => "[{$w['link']}->url]"],
                ['md' => ['<https://…>'], 'spip' => '[->https://…]'],
                ['md' => ['![alt](url)'], 'spip' => '[alt->url]'],
            ],
            'lists' => [
                ['md' => ["- {$w['item']}", "* {$w['item']}", "+ {$w['item']}"], 'spip' => "-* {$w['item']}"],
                ['md' => ["1. {$w['item']}", "1) {$w['item']}"], 'spip' => "-# {$w['item']}"],
                ['md' => ["- {$w['item']}\n  - {$w['item']}"], 'spip' => "-* {$w['item']}\n-** {$w['item']}"],
                ['md' => ["1. {$w['item']}\n   1. {$w['item']}"], 'spip' => "-# {$w['item']}\n-## {$w['item']}"],
            ],
            'blocks' => [
                ['md' => ["> {$w['quote']}\n> {$w['quote_more']}"], 'spip' => "<quote>{$w['quote']}\n{$w['quote_more']}</quote>"],
                ['md' => ["`{$w['code']}`"], 'spip' => "<code>{$w['code']}</code>"],
                ['md' => ["```\n{$w['code']}\n```"], 'spip' => "<cadre>\n{$w['code']}\n</cadre>"],
                ['md' => ['---'], 'spip' => '----'],
                ['md' => ["| a | b |\n|---|---|\n| 1 | 2 |"], 'spip' => "| {{a}} | {{b}} |\n| 1 | 2 |"],
            ],
            'notes' => [
                ['md' => ["{$w['text']}[^1]\n\n[^1]: {$w['note']}"], 'spip' => "{$w['text']}[[{$w['note']}]]"],
            ],
        ];
    }

    /** @return array<string, string> */
    private static function words(): array
    {
        /** @var array<string, string> $words */
        $words = trans('messages.help.words');

        return $words;
    }
}
