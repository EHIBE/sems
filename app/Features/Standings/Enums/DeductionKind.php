<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum DeductionKind: string implements HasColor, HasIcon, HasLabel
{
    case Fixed = 'fixed';
    case PerJudge = 'per_judge';
    case Percent = 'percent';

    public function isPercent(): bool
    {
        return $this === self::Percent;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Fixed => 'Fixed points',
            self::PerJudge => 'Points per judge',
            self::Percent => 'Percent of the segment score',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Fixed => 'danger',
            self::PerJudge => 'warning',
            self::Percent => 'info',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Fixed => Heroicon::OutlinedMinusCircle,
            self::PerJudge => Heroicon::OutlinedScale,
            self::Percent => Heroicon::OutlinedReceiptPercent,
        };
    }
}
