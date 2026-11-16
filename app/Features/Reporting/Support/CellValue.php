<?php

declare(strict_types=1);

namespace App\Features\Reporting\Support;

final class CellValue
{
    private const string NUMBER_PATTERN = '/^-?(0|[1-9]\d*)(\.\d+)?$/';

    private const string FORMULA_PATTERN = "/^[=+\-@\t\r]/";

    public static function isNumber(int|float|string|null $value): bool
    {
        return is_int($value) || is_float($value) || (is_string($value) && preg_match(self::NUMBER_PATTERN, $value) === 1);
    }

    public static function text(int|float|string|null $value): string
    {
        if ($value === null) {
            return '';
        }

        if (self::isNumber($value)) {
            return (string) $value;
        }

        return self::neutralise((string) $value);
    }

    public static function sheet(int|float|string|null $value): int|float|string|null
    {
        if (! is_string($value)) {
            return $value;
        }

        if (preg_match(self::NUMBER_PATTERN, $value) !== 1) {
            return self::neutralise($value);
        }

        return str_contains($value, '.') ? (float) $value : (int) $value;
    }

    public static function neutralise(string $text): string
    {
        return preg_match(self::FORMULA_PATTERN, $text) === 1 ? "'".$text : $text;
    }
}
