<?php

declare(strict_types=1);

namespace App\Features\Reporting\Enums;

enum ReportOrientation: string
{
    case Portrait = 'portrait';
    case Landscape = 'landscape';

    private const int PORTRAIT_MAX_COLUMNS = 6;

    public static function forColumnCount(int $columns): self
    {
        return $columns > self::PORTRAIT_MAX_COLUMNS ? self::Landscape : self::Portrait;
    }
}
