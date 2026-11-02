<?php

declare(strict_types=1);

namespace App\Features\Editions\DTOs;

use App\Features\Editions\Enums\OverallScoringMethod;

final readonly class OverallScoringData
{
    /**
     * @param  array<int, CategoryWeightData>  $weights  Ordered by category id, empty for accumulated points
     */
    public function __construct(
        public OverallScoringMethod $method,
        public array $weights = [],
    ) {}

    public static function accumulated(): self
    {
        return new self(OverallScoringMethod::Accumulated);
    }

    public function isPercentage(): bool
    {
        return $this->method->isPercentage();
    }
}
