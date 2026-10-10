<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;

final readonly class JudgeLockData
{
    public function __construct(
        public int $revision,
        public CarbonImmutable $lockedAt,
    ) {}
}
