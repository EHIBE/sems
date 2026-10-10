<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use Carbon\CarbonImmutable;

final class Row
{
    public static function integer(object $row, string $column): int
    {
        return self::nullableInteger($row, $column) ?? 0;
    }

    public static function nullableInteger(object $row, string $column): ?int
    {
        $value = get_object_vars($row)[$column] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    public static function text(object $row, string $column): string
    {
        $value = get_object_vars($row)[$column] ?? null;

        return is_string($value) ? $value : '';
    }

    public static function moment(object $row, string $column): ?CarbonImmutable
    {
        $value = get_object_vars($row)[$column] ?? null;

        return is_string($value) && $value !== '' ? CarbonImmutable::parse($value, 'UTC') : null;
    }
}
