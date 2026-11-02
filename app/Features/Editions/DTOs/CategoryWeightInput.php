<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

final readonly class CategoryWeightInput
{
    public function __construct(
        public int $categoryId,
        public int $weightHundredths,
    ) {}
}
