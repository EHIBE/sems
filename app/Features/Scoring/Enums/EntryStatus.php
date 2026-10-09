<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

enum EntryStatus: string
{
    case Competing = 'competing';
    case Forfeit = 'forfeit';
    case Disqualified = 'disqualified';
    case NoShow = 'no_show';

    public function isCompeting(): bool
    {
        return $this === self::Competing;
    }
}
