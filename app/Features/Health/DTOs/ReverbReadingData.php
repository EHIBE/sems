<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

use Carbon\CarbonImmutable;

final readonly class ReverbReadingData
{
    public function __construct(
        public bool $isReachable,
        public CarbonImmutable $checkedAt,
    ) {}
}
