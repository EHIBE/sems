<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use App\Features\Editions\Enums\OverallScoringMethod;

final readonly class SaveOverallScoringData
{
    /**
     * @param  array<int, CategoryWeightInput>  $weights  Empty for accumulated points
     */
    public function __construct(
        public int $editionId,
        public OverallScoringMethod $method,
        public array $weights,
    ) {}
}
