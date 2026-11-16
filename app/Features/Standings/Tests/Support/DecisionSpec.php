<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Standings\DTOs\TieDecisionData;

final readonly class DecisionSpec
{
    public const string REASON = 'COA compared the photographed score sheets.';

    /**
     * @param  array<int, int>  $teamIds
     * @param  array<int, int>  $decidedOrder
     */
    public function __construct(
        private array $teamIds,
        private array $decidedOrder,
    ) {}

    public function for(StandingsWorld $world): TieDecisionData
    {
        return new TieDecisionData($world->editionId, $this->teamIds, $this->decidedOrder, self::REASON);
    }
}
