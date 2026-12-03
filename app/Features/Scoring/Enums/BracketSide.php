<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum BracketSide: string implements HasColor, HasIcon, HasLabel
{
    case Winners = 'winners';
    case Losers = 'losers';
    case GrandFinal = 'grand_final';
    case ThirdPlace = 'third_place';
    case Group = 'group';
    case Final = 'final';

    public function getLabel(): string
    {
        return match ($this) {
            self::Winners => 'Winners bracket',
            self::Losers => 'Losers bracket',
            self::GrandFinal => 'Grand final',
            self::ThirdPlace => 'Battle for Third',
            self::Group => 'Round robin',
            self::Final => 'Final',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Winners => 'primary',
            self::Losers => 'warning',
            self::GrandFinal => 'success',
            self::ThirdPlace => 'info',
            self::Group => 'gray',
            self::Final => 'success',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Winners => Heroicon::OutlinedArrowTrendingUp,
            self::Losers => Heroicon::OutlinedArrowTrendingDown,
            self::GrandFinal => Heroicon::OutlinedTrophy,
            self::ThirdPlace => Heroicon::OutlinedStar,
            self::Group => Heroicon::OutlinedTableCells,
            self::Final => Heroicon::OutlinedTrophy,
        };
    }

    public function isElimination(): bool
    {
        return $this !== self::Group;
    }
}
