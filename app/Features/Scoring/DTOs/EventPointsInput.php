<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;

final readonly class EventPointsInput
{
    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<int, int>  $tenthsByRank  Points table in integer tenths keyed by rank from 1
     */
    public function __construct(
        public array $entries,
        public array $tenthsByRank,
        public TiePolicy $tiePolicy,
        public ForfeitPolicy $forfeitPolicy,
    ) {}
}
