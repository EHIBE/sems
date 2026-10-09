<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

final class PointsText
{
    public static function fromTenths(int $tenths): string
    {
        $magnitude = abs($tenths);

        return ($tenths < 0 ? '-' : '').intdiv($magnitude, 10).'.'.($magnitude % 10);
    }
}
