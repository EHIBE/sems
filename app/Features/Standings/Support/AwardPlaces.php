<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

final class AwardPlaces
{
    public static function ordinal(int $place): string
    {
        return match ($place) {
            1 => '1st',
            2 => '2nd',
            3 => '3rd',
            default => $place.'th',
        };
    }
}
