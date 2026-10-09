<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\VersionState;
use Carbon\CarbonImmutable;

final readonly class ResultVersionData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public ?int $roundId,
        public int $versionNumber,
        public VersionState $state,
        public bool $corrected,
        public ?string $clientUuid,
        public ?int $createdBy,
        public ?string $remarks,
        public ?CarbonImmutable $clientCreatedAt,
        public int $photosExpected,
        public int $photosReceived,
        public ?int $reopenedFromId,
        public ?CarbonImmutable $submittedAt,
        public ?CarbonImmutable $approvedAt,
        public ?CarbonImmutable $releaseAt,
        public ?CarbonImmutable $publishedAt,
        public ?CarbonImmutable $lockedAt,
        public array $entries,
    ) {}

    public function isFinalRanking(): bool
    {
        return $this->roundId === null;
    }

    public function photosPending(): bool
    {
        return $this->photosReceived < $this->photosExpected;
    }
}
