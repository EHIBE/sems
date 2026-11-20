<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum CurtainMode: string implements HasDescription, HasLabel
{
    case Curtain = 'curtain';
    case Anonymous = 'anonymous';

    public function getLabel(): string
    {
        return match ($this) {
            self::Curtain => 'Curtain',
            self::Anonymous => 'Anonymous',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Curtain => 'The standings area shows only your headline and message. No lanes, ranks or points.',
            self::Anonymous => 'Lanes, ranks and points stay. Every team shows as a mystery bib with no code, name or colours.',
        };
    }
}
