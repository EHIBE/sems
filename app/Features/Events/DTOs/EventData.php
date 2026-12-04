<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use Carbon\CarbonImmutable;

final readonly class EventData
{
    public function __construct(
        public int $id,
        public int $editionId,
        public int $categoryId,
        public string $categoryName,
        public string $name,
        public ScoringFormat $scoringFormat,
        public bool $isScored,
        public bool $isJudged,
        public TiePolicy $tiePolicy,
        public ForfeitPolicy $forfeitPolicy,
        public RoundRule $roundRule,
        public ?int $releaseDelayOverride,
        public ?int $officialVersionId,
        public ?CarbonImmutable $lockedAt,
        public bool $editionIsRehearsal = false,
        public CompetitionFormat $competitionFormat = CompetitionFormat::FinalRankingOnly,
        public bool $isPageant = false,
        public ?int $parentEventId = null,
        public ?int $segmentWeightHundredths = null,
        public bool $isOpenToPublic = true,
        public bool $releasesResults = true,
        public MatchSettingsData $match = new MatchSettingsData,
        public bool $isOnePlacePerCollege = false,
        public ?int $cutSize = null,
    ) {}

    public function isLocked(): bool
    {
        return $this->lockedAt instanceof CarbonImmutable;
    }

    public function isSegment(): bool
    {
        return $this->parentEventId !== null;
    }

    public function countsTowardStandings(): bool
    {
        return $this->isScored && ! $this->isSegment();
    }

    public function releasesPublicly(): bool
    {
        return $this->countsTowardStandings() && $this->releasesResults;
    }
}
