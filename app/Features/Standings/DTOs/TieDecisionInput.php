<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class TieDecisionInput
{
    /**
     * @param  array<int, int>  $departmentIds  The departments the decision covers, in no particular order
     * @param  array<int, int>  $decidedOrder  The same departments, best first
     */
    public function __construct(
        public int $id,
        public array $departmentIds,
        public array $decidedOrder,
    ) {}
}
