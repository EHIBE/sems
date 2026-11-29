<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum TeamStanding: string implements HasColor, HasIcon, HasLabel
{
    case Alive = 'alive';
    case InLosersBracket = 'in_losers_bracket';
    case Eliminated = 'eliminated';
    case Champion = 'champion';
    case Playing = 'playing';

    public function getLabel(): string
    {
        return match ($this) {
            self::Alive => 'Unbeaten',
            self::InLosersBracket => 'In the losers bracket',
            self::Eliminated => 'Out',
            self::Champion => 'Champion',
            self::Playing => 'In the league',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Alive => 'success',
            self::InLosersBracket => 'warning',
            self::Eliminated => 'gray',
            self::Champion => 'primary',
            self::Playing => 'info',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Alive => Heroicon::OutlinedArrowTrendingUp,
            self::InLosersBracket => Heroicon::OutlinedArrowTrendingDown,
            self::Eliminated => Heroicon::OutlinedXCircle,
            self::Champion => Heroicon::OutlinedTrophy,
            self::Playing => Heroicon::OutlinedTableCells,
        };
    }
}
