<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;

final readonly class EntryPointsData
{
    public function __construct(
        public int $entryId,
        public EntryStatus $status,
        public ?int $displayedRank,
        public int $pointsTenths,
        public ?Medal $medal,
    ) {}
}
