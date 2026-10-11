<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use InvalidArgumentException;

final class FixedPoint
{
    public const int THOUSANDTHS = 3;

    public const int HUNDREDTHS = 2;

    public static function parse(string $input, int $decimals): ?int
    {
        $scale = self::scale($decimals);

        if (preg_match('/^(\d{1,9})(?:\.(\d{1,'.$decimals.'}))?$/', trim($input), $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * $scale + (int) str_pad($parts[2] ?? '', $decimals, '0');
    }

    public static function fromStored(int|float|string|null $decimal, int $decimals): ?int
    {
        $scale = self::scale($decimals);

        if ($decimal === null || preg_match('/^(\d+)(?:\.(\d+))?$/', trim((string) $decimal), $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * $scale + (int) substr(str_pad($parts[2] ?? '', $decimals, '0'), 0, $decimals);
    }

    public static function toStored(int $value, int $decimals): string
    {
        $scale = self::scale($decimals);

        return sprintf('%d.%0'.$decimals.'d', intdiv($value, $scale), $value % $scale);
    }

    public static function toNumber(int $value, int $decimals): int|float
    {
        $scale = self::scale($decimals);

        return $value % $scale === 0 ? intdiv($value, $scale) : $value / $scale;
    }

    public static function toText(int $value, int $decimals): string
    {
        $stored = self::toStored($value, $decimals);

        return rtrim(rtrim($stored, '0'), '.');
    }

    private static function scale(int $decimals): int
    {
        return match ($decimals) {
            self::HUNDREDTHS => 100,
            self::THOUSANDTHS => 1000,
            default => throw new InvalidArgumentException('Only hundredths and thousandths are supported.'),
        };
    }
}
