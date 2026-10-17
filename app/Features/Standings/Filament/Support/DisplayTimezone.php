<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Support;

final class DisplayTimezone
{
    private const string FALLBACK = 'Asia/Manila';

    public static function name(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK;
    }
}
