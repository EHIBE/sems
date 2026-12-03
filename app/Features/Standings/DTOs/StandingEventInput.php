<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use Carbon\CarbonImmutable;

final readonly class StandingEventInput
{
    /**
     * @param  array<int, int>  $tenthsByRank  Points table in integer tenths keyed by rank from 1
     * @param  array<int, int>  $teamByEntry  Team id keyed by event entry id
     * @param  array<int, EntryResultData>  $entries  Entries of the counted version
     * @param  array<int, EntryResultData>  $previousEntries  Entries of the version published before a correction, otherwise empty
     */
    public function __construct(
        public int $eventId,
        public string $eventName,
        public int $categoryId,
        public string $categoryName,
        public TiePolicy $tiePolicy,
        public ForfeitPolicy $forfeitPolicy,
        public array $tenthsByRank,
        public array $teamByEntry,
        public int $versionId,
        public int $versionNumber,
        public bool $corrected,
        public ?CarbonImmutable $releasedAt,
        public array $entries,
        public array $previousEntries = [],
        public bool $isOnePlacePerCollege = false,
    ) {}
}
