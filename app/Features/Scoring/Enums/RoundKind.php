<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum RoundKind: string implements HasColor, HasIcon, HasLabel
{
    case Informational = 'informational';
    case Judged = 'judged';

    public function getLabel(): string
    {
        return match ($this) {
            self::Informational => 'Informational',
            self::Judged => 'Judged',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Informational => 'gray',
            self::Judged => 'primary',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Informational => Heroicon::OutlinedInformationCircle,
            self::Judged => Heroicon::OutlinedStar,
        };
    }
}
