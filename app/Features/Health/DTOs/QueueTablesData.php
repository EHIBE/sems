<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class QueueTablesData
{
    public function __construct(
        public string $jobs,
        public string $failedJobs,
    ) {}
}
