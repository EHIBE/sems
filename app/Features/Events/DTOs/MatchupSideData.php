<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class MatchupSideData
{
    /**
     * @param  string|null  $placeholder  What a side taken from an earlier round reads as, such as "Winner of Round 1"
     */
    public function __construct(
        public int $side,
        public ?int $eventEntryId,
        public ?string $placeholder,
    ) {}

    public function isResolved(): bool
    {
        return $this->eventEntryId !== null;
    }
}
