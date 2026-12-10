<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\MarkdownToSpipConverter;
use App\Support\SyntaxReference;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SyntaxReferenceTest extends TestCase
{
    #[TestWith(['fr'])]
    #[TestWith(['en'])]
    public function test_every_variant_in_the_guide_table_converts_to_the_spip_shown(string $locale): void
    {
        app()->setLocale($locale);

        foreach (SyntaxReference::groups() as $rows) {
            foreach ($rows as $row) {
                foreach ($row['md'] as $markdown) {
                    $this->assertSame($row['spip'], MarkdownToSpipConverter::convert($markdown), $markdown);
                }
            }
        }
    }
}
