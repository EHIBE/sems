<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

final readonly class FailedJobPageData
{
    /**
     * @param  array<int, FailedJobData>  $jobs
     */
    public function __construct(
        public array $jobs,
        public int $total,
    ) {}
}
