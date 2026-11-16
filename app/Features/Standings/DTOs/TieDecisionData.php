<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class TieDecisionData
{
    public const int MINIMUM_REASON_LENGTH = 10;

    public const int MAXIMUM_REASON_LENGTH = 1000;

    /**
     * @param  array<int, int>  $teamIds  The tied teams
     * @param  array<int, int>  $decidedOrder  The same teams, best first
     */
    public function __construct(
        public int $editionId,
        public array $teamIds,
        public array $decidedOrder,
        public string $reason,
    ) {}
}
