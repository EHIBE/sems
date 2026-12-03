<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum CompetitionFormat: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case FinalRankingOnly = 'final_ranking';
    case RoundRobin = 'round_robin';
    case SingleElimination = 'single_elimination';
    case DoubleElimination = 'double_elimination';
    case RoundRobinFinal = 'round_robin_final';

    public function getLabel(): string
    {
        return match ($this) {
            self::FinalRankingOnly => 'Final ranking only',
            self::RoundRobin => 'Round robin',
            self::SingleElimination => 'Single elimination',
            self::DoubleElimination => 'Double elimination',
            self::RoundRobinFinal => 'Round robin and final',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::FinalRankingOnly => 'One final ranking decides the places, entered by the volunteer or tabulated from the judges. Rounds are optional and made by hand.',
            self::RoundRobin => 'Every team plays every other team once. The league table decides the places.',
            self::SingleElimination => 'A team is out after one loss. The bracket decides the places.',
            self::DoubleElimination => 'A team is out after two losses. Winners and losers brackets meet in a grand final.',
            self::RoundRobinFinal => 'Every team plays every other team once, then league ranks 1 and 2 play a final. The final decides first and second, and the league table places the rest.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::FinalRankingOnly => 'gray',
            self::RoundRobin => 'info',
            self::SingleElimination => 'primary',
            self::DoubleElimination => 'warning',
            self::RoundRobinFinal => 'success',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::FinalRankingOnly => Heroicon::OutlinedListBullet,
            self::RoundRobin => Heroicon::OutlinedArrowPath,
            self::SingleElimination => Heroicon::OutlinedTrophy,
            self::DoubleElimination => Heroicon::OutlinedSquare2Stack,
            self::RoundRobinFinal => Heroicon::OutlinedFlag,
        };
    }

    public function isGenerated(): bool
    {
        return $this !== self::FinalRankingOnly;
    }

    public function isElimination(): bool
    {
        return $this === self::SingleElimination || $this === self::DoubleElimination;
    }
}
