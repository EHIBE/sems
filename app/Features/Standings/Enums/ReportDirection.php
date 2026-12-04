<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ReportDirection: string implements HasColor, HasIcon, HasLabel
{
    case Deduction = 'deduction';
    case Addition = 'addition';

    public function isAddition(): bool
    {
        return $this === self::Addition;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Deduction => 'Deduction',
            self::Addition => 'Addition',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Deduction => 'danger',
            self::Addition => 'success',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Deduction => Heroicon::OutlinedMinusCircle,
            self::Addition => Heroicon::OutlinedPlusCircle,
        };
    }
}
