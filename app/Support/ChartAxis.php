<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Integer graduations for a chart's value axis.
 */
final class ChartAxis
{
    /**
     * Ticks from 0 to a round maximum covering $max, at most $maxIntervals
     * intervals apart. The step is a whole 1, 2 or 5 times a power of ten, so
     * small counts never produce repeated labels once rounded.
     *
     * @return list<int>
     */
    public static function ticks(int $max, int $maxIntervals = 4): array
    {
        $step = self::niceStep(max(1, $max) / $maxIntervals);
        $top = $step * (int) ceil(max(1, $max) / $step);

        return range(0, $top, $step);
    }

    private static function niceStep(float $rough): int
    {
        if ($rough <= 1) {
            return 1;
        }

        $magnitude = 10 ** (int) floor(log10($rough));
        $normalized = $rough / $magnitude;

        foreach ([1, 2, 5] as $factor) {
            if ($normalized <= $factor) {
                return $factor * $magnitude;
            }
        }

        return 10 * $magnitude;
    }
}
