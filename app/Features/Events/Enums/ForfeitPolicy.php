<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ForfeitPolicy: string implements HasColor, HasIcon, HasLabel
{
    case CloseGap = 'close_gap';
    case KeepRank = 'keep_rank';

    public function getLabel(): string
    {
        return match ($this) {
            self::CloseGap => 'Close the gap',
            self::KeepRank => 'Keep the entered ranks',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::CloseGap => 'info',
            self::KeepRank => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::CloseGap => Heroicon::OutlinedArrowsUpDown,
            self::KeepRank => Heroicon::OutlinedLockClosed,
        };
    }
}
