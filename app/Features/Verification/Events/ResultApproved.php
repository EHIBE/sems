<?php

declare(strict_types=1);

namespace App\Features\Verification\Events;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ResultApproved implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public ?int $roundId,
        public int $versionId,
        public int $versionNumber,
        public int $approvedByUserId,
        public ?int $volunteerUserId,
        public ?CarbonImmutable $releaseAt,
        public bool $corrected,
    ) {}
}
