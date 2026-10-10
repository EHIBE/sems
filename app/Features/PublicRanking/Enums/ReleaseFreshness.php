<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ReleaseFreshness: string implements HasColor, HasIcon, HasLabel
{
    case UpToDate = 'up_to_date';
    case Overdue = 'overdue';
    case Late = 'late';
    case NotReleased = 'not_released';
    case NotPublished = 'not_published';

    public function getLabel(): string
    {
        return match ($this) {
            self::UpToDate => 'Up to date',
            self::Overdue => 'Release due',
            self::Late => 'Release late',
            self::NotReleased => 'Nothing released yet',
            self::NotPublished => 'Not published',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::UpToDate => 'success',
            self::Overdue => 'warning',
            self::Late => 'danger',
            self::NotReleased, self::NotPublished => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::UpToDate => Heroicon::OutlinedCheckCircle,
            self::Overdue => Heroicon::OutlinedClock,
            self::Late => Heroicon::OutlinedExclamationTriangle,
            self::NotReleased => Heroicon::OutlinedMinusCircle,
            self::NotPublished => Heroicon::OutlinedNoSymbol,
        };
    }
}
