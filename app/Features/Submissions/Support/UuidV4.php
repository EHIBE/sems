<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

final class UuidV4
{
    public const string PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    public static function matches(string $value): bool
    {
        return preg_match(self::PATTERN, $value) === 1;
    }
}
