<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

final class PercentText
{
    public static function fromHundredths(int $hundredths): string
    {
        $magnitude = abs($hundredths);

        return ($hundredths < 0 ? '-' : '').intdiv($magnitude, 100).'.'.str_pad((string) ($magnitude % 100), 2, '0', STR_PAD_LEFT);
    }
}
