<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\DTOs;

use App\Features\PublicRanking\Enums\ReleaseFreshness;
use Carbon\CarbonImmutable;

final readonly class ReleaseOverviewData
{
    /**
     * @param  list<UpcomingReleaseData>  $waiting  Earliest release time first
     */
    public function __construct(
        public int $editionId,
        public string $editionName,
        public bool $isRehearsal,
        public array $waiting,
        public int $releasedCount,
        public int $withheldCount,
        public ?CarbonImmutable $lastReleasedAt,
        public ?int $snapshotVersion,
        public ?CarbonImmutable $oldestDueAt,
        public ReleaseFreshness $freshness,
        public CarbonImmutable $asOf,
        public ?CurtainData $curtain = null,
    ) {}

    public function waitingCount(): int
    {
        return count($this->waiting);
    }

    public function totalCount(): int
    {
        return $this->releasedCount + $this->waitingCount() + $this->withheldCount;
    }
}
