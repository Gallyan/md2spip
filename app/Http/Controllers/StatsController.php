<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Stats;
use App\Support\StatsCounter;
use Illuminate\Contracts\View\View;

/**
 * Renders the public usage statistics dashboard.
 */
final class StatsController extends Controller
{
    public function __invoke(): View
    {
        $raw = Stats::read();

        ksort($raw);

        $totals = [];

        foreach (StatsCounter::cases() as $counter) {
            $totals[$counter->value] = array_sum(array_column($raw, $counter->value));
        }

        $daily = [];

        if ($raw !== []) {
            $start = now()->subDays(29)->startOfDay();
            for ($i = 0; $i < 30; $i++) {
                $date = $start->copy()->addDays($i)->format('Y-m-d');
                $daily[] = [
                    'date' => $date,
                    StatsCounter::Sessions->value => $raw[$date][StatsCounter::Sessions->value] ?? 0,
                    StatsCounter::Conversions->value => $raw[$date][StatsCounter::Conversions->value] ?? 0,
                    StatsCounter::Copies->value => $raw[$date][StatsCounter::Copies->value] ?? 0,
                ];
            }
        }

        return view('stats', [
            'totals' => $totals,
            'daily' => $daily,
        ]);
    }
}
