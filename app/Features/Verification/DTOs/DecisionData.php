<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use Carbon\CarbonImmutable;

final readonly class DecisionData
{
    public function __construct(
        public int $id,
        public int $resultVersionId,
        public ?int $decidedBy,
        public VerificationDecision $decision,
        public ?VersionState $fromState,
        public ?VersionState $toState,
        public ?string $reason,
        public CarbonImmutable $createdAt,
    ) {}
}
