<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Standings\DTOs\TieDecisionData;

final readonly class DecisionSpec
{
    public const string REASON = 'COA compared the photographed score sheets.';

    /**
     * @param  array<int, int>  $departmentIds
     * @param  array<int, int>  $decidedOrder
     */
    public function __construct(
        private array $departmentIds,
        private array $decidedOrder,
    ) {}

    public function for(StandingsWorld $world): TieDecisionData
    {
        return new TieDecisionData($world->editionId, $this->departmentIds, $this->decidedOrder, self::REASON);
    }
}
