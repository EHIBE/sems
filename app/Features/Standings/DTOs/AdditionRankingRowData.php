<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionRankingRowData
{
    /**
     * @param  int|null  $place  The place in the ranking, null when the addition has no place, for example the same points for every team
     */
    public function __construct(
        public int $teamId,
        public ?int $place,
        public int $pointsTenths,
    ) {}
}
