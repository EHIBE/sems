<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;

final readonly class ReviewQueueRowData
{
    public function __construct(
        public int $versionId,
        public int $versionNumber,
        public int $eventId,
        public string $eventName,
        public string $categoryName,
        public string $scopeLabel,
        public VersionState $state,
        public ?CarbonImmutable $submittedAt,
        public int $ageMinutes,
        public string $ageBand,
        public string $volunteerName,
        public ?string $claimedByName,
        public ?CarbonImmutable $claimExpiresAt,
        public int $photosExpected,
        public int $photosReceived,
    ) {}
}
