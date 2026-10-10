<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\VerificationDecision;
use Carbon\CarbonImmutable;

final readonly class ActivityRowData
{
    public function __construct(
        public int $decisionId,
        public int $resultVersionId,
        public CarbonImmutable $decidedAt,
        public string $eventName,
        public string $scopeLabel,
        public int $versionNumber,
        public VerificationDecision $decision,
        public ?VersionState $fromState,
        public ?VersionState $toState,
        public string $decidedBy,
        public ?string $reason,
    ) {}
}
