<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use Carbon\CarbonImmutable;

final class DisplayTime
{
    private const string FALLBACK = 'Asia/Manila';

    public static function timezone(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK;
    }

    public static function iso(?CarbonImmutable $moment): ?string
    {
        return $moment?->setTimezone(self::timezone())->toIso8601String();
    }
}
