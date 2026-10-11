<?php

declare(strict_types=1);

namespace App\Features\Judging\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class RoundTabulated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $roundId,
        public int $tabulationId,
        public int $resultVersionId,
        public bool $isFinalRanking,
    ) {}
}
