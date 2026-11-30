<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketViewData;

interface BracketView
{
    /**
     * @param  array<int, int>  $picks  What-if winners: the winning side of each undecided round, keyed by round id
     */
    public function forEvent(int $eventId, array $picks = []): BracketViewData;

    /**
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $picks  Keyed by plan key
     */
    public function preview(int $eventId, BracketPlanData $plan, array $entryIds, array $picks = []): BracketViewData;
}
