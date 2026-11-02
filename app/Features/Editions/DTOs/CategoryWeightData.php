<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

final readonly class CategoryWeightData
{
    public function __construct(
        public int $categoryId,
        public string $categoryName,
        public int $weightHundredths,
    ) {}
}
