<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class PointsTableData
{
    /**
     * @param  array<int, int>  $tenthsByRank  Points in integer tenths, keyed by rank starting at 1
     */
    public function __construct(
        public int $eventId,
        public array $tenthsByRank,
    ) {}

    public function isEmpty(): bool
    {
        return $this->tenthsByRank === [];
    }
}
