<?php

declare(strict_types=1);

namespace App\Features\Verification\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ResultOpenedForReview implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public ?int $roundId,
        public int $versionId,
        public int $versionNumber,
        public int $claimedByUserId,
        public ?int $volunteerUserId = null,
    ) {}
}
