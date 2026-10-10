<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum TiePolicy: string implements HasColor, HasIcon, HasLabel
{
    case Average = 'average';
    case ShareHigher = 'share_higher';
    case ShareLower = 'share_lower';

    public function getLabel(): string
    {
        return match ($this) {
            self::Average => 'Average (tied entries share the mean)',
            self::ShareHigher => 'Share higher (best rank points)',
            self::ShareLower => 'Share lower (worst rank points)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Average => 'info',
            self::ShareHigher => 'success',
            self::ShareLower => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Average => Heroicon::OutlinedScale,
            self::ShareHigher => Heroicon::OutlinedArrowTrendingUp,
            self::ShareLower => Heroicon::OutlinedArrowsUpDown,
        };
    }
}
