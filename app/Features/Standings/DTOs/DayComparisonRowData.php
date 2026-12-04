<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DayComparisonRowData
{
    public function __construct(
        public int $teamId,
        public string $teamCode,
        public string $squadName,
        public int $dayATenths,
        public int $dayBTenths,
        public int $rankA,
        public int $rankB,
    ) {}

    public function differenceTenths(): int
    {
        return $this->dayBTenths - $this->dayATenths;
    }
}
