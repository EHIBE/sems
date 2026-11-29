<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class SwapBracketTeamsData
{
    public function __construct(
        public int $eventId,
        public int $entryId,
        public int $otherEntryId,
    ) {}
}
