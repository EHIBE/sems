<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class ResolvedSideData
{
    /**
     * @param  string|null  $placeholder  What a sourced side reads as, such as "Winner of Round 1"; null for a side that names its entry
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
