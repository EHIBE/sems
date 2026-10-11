<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Shared\Authorization\TokenBearer;
use Laravel\Sanctum\PersonalAccessToken;

final class JudgeToken
{
    public const string GUARD = 'sanctum';

    private const string PATTERN = '/^judge:event:(\d+)$/';

    public static function eventId(TokenBearer $bearer): ?int
    {
        $token = $bearer->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            return null;
        }

        $abilities = $token->getAttribute('abilities');

        foreach (is_array($abilities) ? $abilities : [] as $ability) {
            if (is_string($ability) && preg_match(self::PATTERN, $ability, $parts) === 1) {
                return (int) $parts[1];
            }
        }

        return null;
    }
}
