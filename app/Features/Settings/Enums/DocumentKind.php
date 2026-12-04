<?php

declare(strict_types=1);

namespace App\Features\Settings\Enums;

enum DocumentKind: string
{
    case Guideline = 'guideline';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Guideline => 'Guideline',
            self::Manual => 'Manual',
        };
    }
}
