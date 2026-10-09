<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\RankingViolation;

final readonly class RankingViolationData
{
    public function __construct(
        public ?int $entryId,
        public RankingViolation $violation,
    ) {}
}
