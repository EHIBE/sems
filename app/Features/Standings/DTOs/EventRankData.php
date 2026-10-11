<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class EventRankData
{
    public function __construct(
        public int $departmentId,
        public string $departmentCode,
        public int $rank,
    ) {}
}
