<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ChartAxis;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChartAxisTest extends TestCase
{
    /**
     * @param  list<int>  $expected
     */
    #[DataProvider('maxima')]
    public function test_ticks_are_distinct_round_integers(int $max, array $expected): void
    {
        $this->assertSame($expected, ChartAxis::ticks($max));
    }

    /**
     * @return array<string, array{int, list<int>}>
     */
    public static function maxima(): array
    {
        return [
            'nothing yet' => [0, [0, 1]],
            'a single visit' => [1, [0, 1]],
            'three' => [3, [0, 1, 2, 3]],
            'seven' => [7, [0, 2, 4, 6, 8]],
            'twenty-seven' => [27, [0, 10, 20, 30]],
            'hundreds' => [180, [0, 50, 100, 150, 200]],
        ];
    }
}
