<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class PointsRowData
{
    public function __construct(
        public int $rank,
        public int $tenths,
    ) {}
}
