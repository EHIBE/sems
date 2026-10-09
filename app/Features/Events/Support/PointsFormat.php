<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

final class PointsFormat
{
    public const int MAX_TENTHS = 999999;

    public static function toDecimal(int $tenths): string
    {
        return intdiv($tenths, 10).'.'.($tenths % 10);
    }

    public static function fromDecimal(string $decimal): int
    {
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '0');

        return ((int) $whole * 10) + (int) substr($fraction.'0', 0, 1);
    }

    public static function parse(int|float|string $value): ?int
    {
        $text = is_string($value) ? trim($value) : (string) $value;

        if (preg_match('/^(\d{1,6})(?:\.(\d)0*)?$/', $text, $matches) !== 1) {
            return null;
        }

        return ((int) $matches[1] * 10) + (int) ($matches[2] ?? '0');
    }
}
