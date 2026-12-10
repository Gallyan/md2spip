<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Stats;
use Illuminate\Http\JsonResponse;

/**
 * Serves the public usage counters, the figures behind /stats, as JSON.
 */
final class StatsJsonController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $days = Stats::days();

        return response()->json([
            'since' => array_key_first($days),
            'totals' => Stats::totals($days),
            'days' => (object) $days,
        ]);
    }
}
