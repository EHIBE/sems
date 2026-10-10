<?php

declare(strict_types=1);

namespace App\Features\Judging\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class TabulationBlocked implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $roundId,
        public string $reason,
    ) {}
}
