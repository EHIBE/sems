<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class BracketSideViewData
{
    /**
     * @param  string|null  $placeholder  What an unresolved side reads as, such as "Winner of Semifinal 1"
     * @param  bool  $hasBye  The team skipped the round before this one
     */
    public function __construct(
        public ?int $entryId,
        public ?string $placeholder,
        public ?int $scoreThousandths = null,
        public bool $isWinner = false,
        public bool $hasBye = false,
    ) {}
}
