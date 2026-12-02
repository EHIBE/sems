<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\DTOs\RoundData;

final readonly class PageantScoresData
{
    /**
     * @param  list<PageantSegmentStateData>  $segments
     * @param  list<EntryData>  $entries
     * @param  list<PageantPlacementData>  $placements  Empty until every segment has a score
     * @param  list<RoundData>  $tiebreakers  The tiebreaker rounds of the segments, oldest first
     */
    public function __construct(
        public EventData $pageant,
        public array $segments,
        public array $entries,
        public array $placements,
        public array $tiebreakers = [],
    ) {}

    /**
     * @return list<list<int>> Each group of two or more pageant entries that share a place, best place first
     */
    public function ties(): array
    {
        $byRank = [];

        foreach ($this->placements as $placement) {
            $byRank[$placement->rank][] = $placement->entryId;
        }

        return array_values(array_filter($byRank, static fn (array $entryIds): bool => count($entryIds) > 1));
    }

    public function hasPendingTiebreaker(): bool
    {
        return array_any($this->tiebreakers, static fn (RoundData $round): bool => $round->officialVersionId === null);
    }

    public function isComplete(): bool
    {
        return $this->placements !== [];
    }

    public function weightTotalHundredths(): int
    {
        return array_sum(array_map(static fn (PageantSegmentStateData $state): int => $state->segment->segmentWeightHundredths ?? 0, $this->segments));
    }
}
