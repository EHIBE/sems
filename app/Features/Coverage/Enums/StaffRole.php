<?php

declare(strict_types=1);

namespace App\Features\Coverage\Enums;

use Filament\Support\Contracts\HasLabel;

enum StaffRole: string implements HasLabel
{
    case Writer = 'writer';
    case Photojournalist = 'photojournalist';

    public function getLabel(): string
    {
        return match ($this) {
            self::Writer => 'Writer',
            self::Photojournalist => 'Photojournalist',
        };
    }
}
