<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use Carbon\CarbonImmutable;

final class QueueAge
{
    public const string FRESH = 'success';

    public const string DUE = 'warning';

    public const string OVERDUE = 'danger';

    public static function band(int $ageSeconds, int $slaMinutes): string
    {
        if (self::isOverdue($ageSeconds, $slaMinutes)) {
            return self::OVERDUE;
        }

        if ($ageSeconds * 2 < $slaMinutes * 60) {
            return self::FRESH;
        }

        return self::DUE;
    }

    public static function isOverdue(int $ageSeconds, int $slaMinutes): bool
    {
        return $ageSeconds > $slaMinutes * 60;
    }

    public static function secondsBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return max(0, $to->getTimestamp() - $from->getTimestamp());
    }

    public static function minutesBetween(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return intdiv(self::secondsBetween($from, $to), 60);
    }
}
