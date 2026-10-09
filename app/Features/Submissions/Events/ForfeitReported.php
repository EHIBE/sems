<?php

declare(strict_types=1);

namespace App\Features\Submissions\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ForfeitReported implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $forfeitReportId,
        public int $eventEntryId,
        public int $reportedByUserId,
    ) {}
}
