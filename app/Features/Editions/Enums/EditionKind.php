<?php

declare(strict_types=1);

namespace App\Features\Editions\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum EditionKind: string implements HasColor, HasIcon, HasLabel
{
    case Real = 'real';
    case Rehearsal = 'rehearsal';

    public function getLabel(): string
    {
        return match ($this) {
            self::Real => 'Real',
            self::Rehearsal => 'Rehearsal',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Real => 'success',
            self::Rehearsal => 'warning',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Real => Heroicon::OutlinedCheckBadge,
            self::Rehearsal => Heroicon::OutlinedBeaker,
        };
    }
}
