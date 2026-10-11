<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;

final readonly class NewVersionValues
{
    public function __construct(
        public int $eventId,
        public ?int $roundId,
        public VersionState $state,
        public bool $corrected,
        public ?string $clientUuid,
        public ?int $createdBy,
        public ?string $remarks,
        public ?CarbonImmutable $clientCreatedAt,
        public int $photosExpected,
        public ?int $reopenedFromId,
        public ?CarbonImmutable $submittedAt,
        public ?CarbonImmutable $approvedAt = null,
        public ?CarbonImmutable $releaseAt = null,
    ) {}
}
