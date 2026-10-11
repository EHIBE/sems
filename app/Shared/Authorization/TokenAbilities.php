<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

final class TokenAbilities
{
    public const string VOLUNTEER = 'volunteer';

    public static function judgeEvent(int $eventId): string
    {
        return 'judge:event:'.$eventId;
    }
}
