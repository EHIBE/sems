<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use Carbon\CarbonImmutable;

final readonly class DecisionFeedRowData
{
    public function __construct(
        public int $decisionId,
        public int $resultVersionId,
        public int $eventId,
        public ?int $roundId,
        public int $versionNumber,
        public VerificationDecision $decision,
        public ?VersionState $fromState,
        public ?VersionState $toState,
        public ?string $reason,
        public ?int $decidedBy,
        public CarbonImmutable $createdAt,
    ) {}
}
