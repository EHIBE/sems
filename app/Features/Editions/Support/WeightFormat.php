<?php

declare(strict_types=1);

namespace App\Features\Editions\Support;

final class WeightFormat
{
    public const int TOTAL_HUNDREDTHS = 10000;

    public const int MIN_HUNDREDTHS = 1;

    public static function toDecimal(int $hundredths): string
    {
        return intdiv($hundredths, 100).'.'.str_pad((string) ($hundredths % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function fromDecimal(string $decimal): int
    {
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '0');

        return ((int) $whole * 100) + (int) substr($fraction.'00', 0, 2);
    }

    public static function parse(mixed $value): ?int
    {
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return null;
        }

        if (preg_match('/^(\d{1,3})(?:\.(\d{1,2})0*)?$/', trim((string) $value), $matches) !== 1) {
            return null;
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '0', 2, '0');
    }
}
