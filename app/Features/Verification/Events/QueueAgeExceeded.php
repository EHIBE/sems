<?php

declare(strict_types=1);

namespace App\Features\Verification\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class QueueAgeExceeded implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $oldestVersionId,
        public int $ageMinutes,
        public int $thresholdMinutes,
    ) {}
}
