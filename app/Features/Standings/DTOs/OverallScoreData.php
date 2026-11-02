<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class OverallScoreData
{
    /**
     * @param  array<int, CategoryScoreData>  $categories  Ordered by category id
     */
    public function __construct(
        public int $scoreHundredths,
        public array $categories,
    ) {}
}
