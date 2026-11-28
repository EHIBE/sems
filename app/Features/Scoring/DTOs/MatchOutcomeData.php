<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\SideOutcome;

final readonly class MatchOutcomeData
{
    public function __construct(
        public int $winnerEntryId,
        public int $loserEntryId,
    ) {}

    public function entryFor(SideOutcome $outcome): int
    {
        return $outcome === SideOutcome::Winner ? $this->winnerEntryId : $this->loserEntryId;
    }
}
