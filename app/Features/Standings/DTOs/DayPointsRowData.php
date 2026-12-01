<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DayPointsRowData
{
    public function __construct(
        public int $teamId,
        public string $teamCode,
        public string $squadName,
        public int $rank,
        public ?int $previousRank,
        public int $dayTenths,
        public int $runningTenths,
        public ?int $projectedDayTenths,
    ) {}

    public function rankChange(): ?int
    {
        return $this->previousRank === null ? null : $this->previousRank - $this->rank;
    }
}
