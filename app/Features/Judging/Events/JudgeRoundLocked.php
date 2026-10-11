<?php

declare(strict_types=1);

namespace App\Features\Judging\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class JudgeRoundLocked implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $roundId,
        public int $judgeAssignmentId,
        public int $revision,
        public int $lockedCount,
        public int $activeJudgeCount,
    ) {}
}
