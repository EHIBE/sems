<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use Carbon\CarbonImmutable;

final class QueueAge
{
    public const string FRESH = 'success';

    public const string DUE = 'warning';

    public const string OVERDUE = 'danger';

    public static function band(int $ageMinutes, int $slaMinutes): string
    {
        if ($ageMinutes * 2 < $slaMinutes) {
            return self::FRESH;
        }

        if ($ageMinutes < $slaMinutes) {
            return self::DUE;
        }

        return self::OVERDUE;
    }

    public static function minutesBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return max(0, intdiv($to->getTimestamp() - $from->getTimestamp(), 60));
    }
}
