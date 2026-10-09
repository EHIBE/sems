<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class CopyPointsTableData
{
    public function __construct(
        public int $targetEventId,
        public int $sourceEventId,
    ) {}
}
