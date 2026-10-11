<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

enum Medal: string
{
    case Gold = 'gold';
    case Silver = 'silver';
    case Bronze = 'bronze';

    public static function forRank(int $rank): ?self
    {
        return match ($rank) {
            1 => self::Gold,
            2 => self::Silver,
            3 => self::Bronze,
            default => null,
        };
    }
}
