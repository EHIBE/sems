<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum DayStatus: string implements HasColor, HasIcon, HasLabel
{
    case Provisional = 'provisional';
    case Final = 'final';
    case NoEvents = 'no_events';

    public function getLabel(): string
    {
        return match ($this) {
            self::Provisional => 'Provisional',
            self::Final => 'Final',
            self::NoEvents => 'No scored events',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Provisional => 'warning',
            self::Final => 'success',
            self::NoEvents => 'gray',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Provisional => Heroicon::OutlinedClock,
            self::Final => Heroicon::OutlinedCheckBadge,
            self::NoEvents => Heroicon::OutlinedCalendar,
        };
    }
}
