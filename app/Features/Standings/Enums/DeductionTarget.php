<?php

declare(strict_types=1);

namespace App\Features\Standings\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum DeductionTarget: string implements HasColor, HasIcon, HasLabel
{
    case Event = 'event';
    case Category = 'category';

    public static function of(?int $categoryId): self
    {
        return $categoryId === null ? self::Event : self::Category;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Event => 'One event',
            self::Category => 'Category total',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Event => 'gray',
            self::Category => 'warning',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Event => Heroicon::OutlinedCalendarDays,
            self::Category => Heroicon::OutlinedRectangleStack,
        };
    }
}
