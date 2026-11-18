<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AdditionRankingRowData
{
    public function __construct(
        public int $teamId,
        public int $place,
        public int $pointsTenths,
    ) {}
}
