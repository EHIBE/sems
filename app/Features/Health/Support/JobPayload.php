<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

final class JobPayload
{
    private const string UNKNOWN = 'Unknown job';

    public static function displayName(string $payload): string
    {
        $decoded = json_decode($payload, true);
        $name = is_array($decoded) ? ($decoded['displayName'] ?? null) : null;

        return is_string($name) && $name !== '' ? $name : self::UNKNOWN;
    }
}
