<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum PeriodWinnerRule: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case MostPeriodsWon = 'most_periods_won';
    case HighestTotal = 'highest_total';

    public function getLabel(): string
    {
        return match ($this) {
            self::MostPeriodsWon => 'Most periods won',
            self::HighestTotal => 'Highest total',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::MostPeriodsWon => 'Sets or games: the side that wins more periods wins the match, and the match score is the periods won.',
            self::HighestTotal => 'Quarters, halves or innings: the side with more points over all periods wins, and the match score is the total.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::MostPeriodsWon => 'primary',
            self::HighestTotal => 'info',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::MostPeriodsWon => Heroicon::OutlinedSquares2x2,
            self::HighestTotal => Heroicon::OutlinedCalculator,
        };
    }
}
