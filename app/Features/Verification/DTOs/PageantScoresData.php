<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;

final readonly class PageantScoresData
{
    /**
     * @param  list<PageantSegmentStateData>  $segments
     * @param  list<EntryData>  $entries
     * @param  list<PageantPlacementData>  $placements  Empty until every segment has a score
     */
    public function __construct(
        public EventData $pageant,
        public array $segments,
        public array $entries,
        public array $placements,
    ) {}

    public function isComplete(): bool
    {
        return $this->placements !== [];
    }

    public function weightTotalHundredths(): int
    {
        return array_sum(array_map(static fn (PageantSegmentStateData $state): int => $state->segment->segmentWeightHundredths ?? 0, $this->segments));
    }
}
