<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

final class RawScore
{
    public const int MAX_THOUSANDTHS = 99999999;

    public const string INPUT_PATTERN = '/^(\d{1,5})(?:\.(\d{1,3}))?$/D';

    private const int SCALE = 1000;

    private const string STORED_PATTERN = '/^(\d+)(?:\.(\d{1,3})\d*)?$/';

    public static function fromInput(int|float|string $value): ?int
    {
        if (preg_match(self::INPUT_PATTERN, (string) $value, $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * self::SCALE + (int) str_pad($parts[2] ?? '', 3, '0');
    }

    public static function fromStored(?string $decimal): ?int
    {
        if ($decimal === null || preg_match(self::STORED_PATTERN, trim($decimal), $parts) !== 1) {
            return null;
        }

        return (int) $parts[1] * self::SCALE + (int) str_pad($parts[2] ?? '', 3, '0');
    }

    public static function toStored(?int $thousandths): ?string
    {
        if ($thousandths === null) {
            return null;
        }

        return sprintf('%d.%03d', intdiv($thousandths, self::SCALE), $thousandths % self::SCALE);
    }

    public static function toNumber(?int $thousandths): int|float|null
    {
        if ($thousandths === null) {
            return null;
        }

        return $thousandths % self::SCALE === 0 ? intdiv($thousandths, self::SCALE) : $thousandths / self::SCALE;
    }
}
