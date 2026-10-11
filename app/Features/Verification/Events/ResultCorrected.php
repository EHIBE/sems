<?php

declare(strict_types=1);

namespace App\Features\Verification\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ResultCorrected implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public ?int $roundId,
        public int $versionId,
        public int $versionNumber,
        public int $correctedByUserId,
        public ?int $volunteerUserId,
        public string $reason,
        /** @var list<string> */
        public array $changes = [],
    ) {}
}
