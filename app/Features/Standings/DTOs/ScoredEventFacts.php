<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;

final readonly class ScoredEventFacts
{
    /**
     * @param  array<int, int>  $tenthsByRank  Points table in integer tenths keyed by rank from 1
     * @param  array<int, int>  $teamByEntry  Team id keyed by event entry id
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
        public bool $isOnePlacePerCollege = false,
    ) {}
}
