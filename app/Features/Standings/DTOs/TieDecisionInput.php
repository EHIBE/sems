<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class TieDecisionInput
{
    /**
     * @param  array<int, int>  $teamIds  The teams the decision covers, in no particular order
     * @param  array<int, int>  $decidedOrder  The same teams, best first
     */
    public function __construct(
        public int $id,
        public array $teamIds,
        public array $decidedOrder,
    ) {}
}
