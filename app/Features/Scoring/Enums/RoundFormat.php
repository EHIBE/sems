<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum RoundFormat: string implements HasColor, HasIcon, HasLabel
{
    case Match = 'match';
    case Ranked = 'ranked';

    public function getLabel(): string
    {
        return match ($this) {
            self::Match => 'Match',
            self::Ranked => 'Ranked',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Match => 'info',
            self::Ranked => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Match => Heroicon::OutlinedArrowsRightLeft,
            self::Ranked => Heroicon::OutlinedListBullet,
        };
    }
}
