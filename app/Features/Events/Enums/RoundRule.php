<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum RoundRule: string implements HasColor, HasIcon, HasLabel
{
    case None = 'none';
    case LastRoundOnly = 'last_round_only';
    case SumOfRoundScores = 'sum_of_round_scores';
    case WeightedRounds = 'weighted_rounds';

    public function getLabel(): string
    {
        return match ($this) {
            self::None => 'None (final ranking entered directly)',
            self::LastRoundOnly => 'Last round only',
            self::SumOfRoundScores => 'Sum of round scores',
            self::WeightedRounds => 'Weighted rounds',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::LastRoundOnly => 'info',
            self::SumOfRoundScores => 'primary',
            self::WeightedRounds => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::None => Heroicon::OutlinedNoSymbol,
            self::LastRoundOnly => Heroicon::OutlinedFlag,
            self::SumOfRoundScores => Heroicon::OutlinedCalculator,
            self::WeightedRounds => Heroicon::OutlinedAdjustmentsHorizontal,
        };
    }
}
