<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

final class ByteSize
{
    private const array UNITS = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];

    public static function format(float|int $bytes): string
    {
        $value = max(0.0, (float) $bytes);
        $unit = 0;

        while ($value >= 1024.0 && $unit < count(self::UNITS) - 1) {
            $value /= 1024.0;
            $unit++;
        }

        return $unit === 0
            ? number_format($value, 0).' B'
            : number_format($value, 1).' '.self::UNITS[$unit];
    }
}
