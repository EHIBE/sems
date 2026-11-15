<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;

final readonly class EventPointsLineData
{
    public function __construct(
        public int $eventId,
        public int $categoryId,
        public string $eventName,
        public EntryStatus $status,
        public ?int $displayedRank,
        public int $pointsTenths,
        public ?Medal $medal,
        public int $deductedTenths = 0,
    ) {}

    public function adjustedTenths(): int
    {
        return $this->pointsTenths - $this->deductedTenths;
    }
}
