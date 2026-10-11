<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ScoringFormat: string implements HasColor, HasIcon, HasLabel
{
    case RankPoints = 'rank_points';
    case RoundRobin = 'round_robin';
    case Rubric = 'rubric';

    public function getLabel(): string
    {
        return match ($this) {
            self::RankPoints => 'Rank points',
            self::RoundRobin => 'Round robin',
            self::Rubric => 'Rubric',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::RankPoints => 'primary',
            self::RoundRobin => 'info',
            self::Rubric => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::RankPoints => Heroicon::OutlinedTrophy,
            self::RoundRobin => Heroicon::OutlinedArrowPath,
            self::Rubric => Heroicon::OutlinedClipboardDocumentCheck,
        };
    }
}
