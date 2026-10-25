<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use Carbon\CarbonImmutable;

final class DisplayTimezone
{
    private const string FALLBACK = 'Asia/Manila';

    public static function name(): string
    {
        $timezone = config('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK;
    }

    public static function format(?CarbonImmutable $moment, string $format = 'j M Y H:i'): string
    {
        return $moment instanceof CarbonImmutable ? $moment->setTimezone(self::name())->format($format) : '-';
    }
}
