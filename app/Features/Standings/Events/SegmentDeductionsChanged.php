<?php

declare(strict_types=1);

namespace App\Features\Standings\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class SegmentDeductionsChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $segmentEventId,
    ) {}
}
