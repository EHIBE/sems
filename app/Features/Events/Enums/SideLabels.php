<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum SideLabels: string implements HasDescription, HasLabel
{
    case HomeAndAway = 'home_and_away';
    case GovernmentAndOpposition = 'government_and_opposition';

    public function getLabel(): string
    {
        return match ($this) {
            self::HomeAndAway => 'Home and Away',
            self::GovernmentAndOpposition => 'Government and Opposition',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::HomeAndAway => 'The first side of a match is Home, the second is Away.',
            self::GovernmentAndOpposition => 'The first side of a match is Government, the second is Opposition, as in Debate.',
        };
    }

    public function first(): string
    {
        return match ($this) {
            self::HomeAndAway => 'Home',
            self::GovernmentAndOpposition => 'Government',
        };
    }

    public function second(): string
    {
        return match ($this) {
            self::HomeAndAway => 'Away',
            self::GovernmentAndOpposition => 'Opposition',
        };
    }

    public function isNamed(): bool
    {
        return $this !== self::HomeAndAway;
    }
}
