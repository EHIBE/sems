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

    /**
     * @param  list<int>|null  $periods
     * @return string|null The score followed by the score of each period, such as "2.000 (25, 25)"
     */
    public static function withPeriods(?int $thousandths, ?array $periods): ?string
    {
        if ($periods === null) {
            return $thousandths === null ? null : self::fromThousandths($thousandths);
        }

        return self::fromThousandths($thousandths).' ('.implode(', ', $periods).')';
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
