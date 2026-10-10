<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

final class ScoreText
{
    private const int SCALE = 1000;

    public static function fromThousandths(?int $thousandths): string
    {
        if ($thousandths === null) {
            return '-';
        }

        $sign = $thousandths < 0 ? '-' : '';
        $absolute = abs($thousandths);

        return sprintf('%s%d.%03d', $sign, intdiv($absolute, self::SCALE), $absolute % self::SCALE);
    }

    public static function toThousandths(string $text): ?int
    {
        $trimmed = trim($text);

        if (preg_match('/^(\d{1,5})(?:\.(\d{1,3}))?$/', $trimmed, $parts) !== 1) {
            return null;
        }

        $fraction = str_pad($parts[2] ?? '', 3, '0');

        return ((int) $parts[1] * self::SCALE) + (int) $fraction;
    }
}
