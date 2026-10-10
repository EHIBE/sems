<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

use Carbon\CarbonImmutable;

final readonly class FailedJobData
{
    public function __construct(
        public int $id,
        public string $uuid,
        public string $queue,
        public string $name,
        public CarbonImmutable $failedAt,
        public string $summary,
    ) {}
}
