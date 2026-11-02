<?php

declare(strict_types=1);

namespace App\Features\Editions\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum OverallScoringMethod: string implements HasColor, HasDescription, HasLabel
{
    case Accumulated = 'accumulated';
    case Percentage = 'percentage';

    public function isPercentage(): bool
    {
        return $this === self::Percentage;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Accumulated => 'Accumulated points',
            self::Percentage => 'Percentage-based',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Accumulated => 'The department with the most points across every event leads.',
            self::Percentage => 'Each category carries a share of 100 percent. A category winner earns the full share and the others earn it in proportion to their points.',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Accumulated => 'gray',
            self::Percentage => 'info',
        };
    }
}
