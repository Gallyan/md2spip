<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\ChartAxis;
use App\Support\Stats;
use App\Support\StatsCounter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Renders the public usage statistics dashboard.
 */
final class StatsController extends Controller
{
    /** Periods offered on the daily chart, in days. */
    public const PERIODS = [7, 30, 90];

    private const DEFAULT_PERIOD = 30;

    /** Counters drawn on the daily chart, one small bar chart each. */
    private const CHARTED = [StatsCounter::Sessions, StatsCounter::Conversions, StatsCounter::Copies];

    public function __invoke(Request $request): View
    {
        $recorded = Stats::days();
        $period = $this->period($request);
        $days = $recorded === [] ? [] : $this->lastDays($recorded, $period);

        return view('stats', [
            'totals' => Stats::totals($recorded),
            'since' => $recorded === [] ? null : Carbon::parse(array_key_first($recorded)),
            'period' => $period,
            'days' => $days,
            'series' => $this->series($days),
            'labelStep' => intdiv($period, 6) ?: 1,
        ]);
    }

    private function period(Request $request): int
    {
        $requested = $request->integer('days', self::DEFAULT_PERIOD);

        return in_array($requested, self::PERIODS, true) ? $requested : self::DEFAULT_PERIOD;
    }

    /**
     * @param  array<string, array<string, int>>  $recorded
     * @return list<array{date: Carbon, values: array<string, int>, today: bool}>
     */
    private function lastDays(array $recorded, int $period): array
    {
        $today = now()->startOfDay();
        $days = [];

        for ($offset = $period - 1; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset);

            $days[] = [
                'date' => $date,
                'values' => Stats::fill($recorded[$date->toDateString()] ?? []),
                'today' => $offset === 0,
            ];
        }

        return $days;
    }

    /**
     * @param  list<array{date: Carbon, values: array<string, int>, today: bool}>  $days
     * @return list<array{counter: StatsCounter, total: int, ticks: list<int>}>
     */
    private function series(array $days): array
    {
        $series = [];

        foreach (self::CHARTED as $counter) {
            $values = array_map(fn (array $day): int => $day['values'][$counter->value], $days);

            $series[] = [
                'counter' => $counter,
                'total' => array_sum($values),
                'ticks' => ChartAxis::ticks(max([0, ...$values]), 2),
            ];
        }

        return $series;
    }
}
