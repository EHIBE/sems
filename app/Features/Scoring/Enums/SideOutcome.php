<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

enum SideOutcome: string
{
    case Winner = 'winner';
    case Loser = 'loser';

    public function placeholder(string $roundName): string
    {
        return match ($this) {
            self::Winner => 'Winner of '.$roundName,
            self::Loser => 'Loser of '.$roundName,
        };
    }
}
