<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum DeliberationStatus: string implements HasColor, HasIcon, HasLabel
{
    case NotStarted = 'not_started';
    case InDeliberation = 'in_deliberation';
    case Finalized = 'finalized';

    public function canChangeDeductions(): bool
    {
        return $this === self::InDeliberation;
    }

    public function canChangeAdditions(): bool
    {
        return $this !== self::Finalized;
    }

    public function appliesDeductionsTo(StandingView $view): bool
    {
        return $this === self::Finalized || ($this === self::InDeliberation && $view === StandingView::Projected);
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::InDeliberation => 'In deliberation',
            self::Finalized => 'Finalized',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::NotStarted => 'gray',
            self::InDeliberation => 'warning',
            self::Finalized => 'success',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::NotStarted => Heroicon::OutlinedPauseCircle,
            self::InDeliberation => Heroicon::OutlinedScale,
            self::Finalized => Heroicon::OutlinedLockClosed,
        };
    }
}
