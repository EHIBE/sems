<?php

declare(strict_types=1);

namespace App\Features\Health\Enums;

enum ServiceStatus: string
{
    case Ok = 'ok';
    case Degraded = 'degraded';

    public function httpStatus(): int
    {
        return match ($this) {
            self::Ok => 200,
            self::Degraded => 503,
        };
    }
}
