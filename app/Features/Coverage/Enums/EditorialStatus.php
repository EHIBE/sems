<?php

declare(strict_types=1);

namespace App\Features\Coverage\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum EditorialStatus: string implements HasColor, HasIcon, HasLabel
{
    case Pending = 'pending';
    case PubmatCreated = 'pubmat_created';
    case Posted = 'posted';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::PubmatCreated => 'Pubmat created',
            self::Posted => 'Posted',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::PubmatCreated => 'warning',
            self::Posted => 'success',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Pending => Heroicon::OutlinedClock,
            self::PubmatCreated => Heroicon::OutlinedPhoto,
            self::Posted => Heroicon::OutlinedCheckCircle,
        };
    }
}
