<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Scoring\DTOs\ResolvedSideData;
use App\Features\Scoring\DTOs\RoundData;

final readonly class VolunteerEventDetailData
{
    /**
     * @param  array<int, VolunteerLatestData>  $latest
     * @param  array<int, RoundData>  $rounds  The rounds the volunteer may see: those assigned to them, and the judged rounds when they cover the whole event
     * @param  array<int, list<ResolvedSideData>>  $sides  The resolved sides of each match round, keyed by round id
     * @param  array<int, string>  $venueNames  Venue names keyed by id
     * @param  list<int>  $decidingRoundIds  The rounds that use the final period count: the Final, the Grand Final and its reset
     */
    public function __construct(
        public VolunteerEventData $event,
        public array $latest,
        public array $rounds,
        public bool $isWholeEvent = true,
        public array $sides = [],
        public array $venueNames = [],
        public array $decidingRoundIds = [],
    ) {}
}
