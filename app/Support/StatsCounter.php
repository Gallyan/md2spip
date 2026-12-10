<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Daily usage counters stored in stats.json, keyed by their value.
 */
enum StatsCounter: string
{
    case Sessions = 'sessions';
    case Conversions = 'conversions';
    case Copies = 'copies';
    case TotalChars = 'total_chars';
    case ApiConversions = 'api_conversions';
}
