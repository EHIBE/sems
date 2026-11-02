<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class CategoryScoreData
{
    public function __construct(
        public int $categoryId,
        public string $categoryName,
        public int $weightHundredths,
        public int $pointsTenths,
        public int $scoreHundredths,
        public int $contributionHundredths,
    ) {}
}
