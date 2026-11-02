<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Standings\Enums\StandingView;
use Carbon\CarbonImmutable;

final readonly class StandingsData
{
    /**
     * @param  array<int, StandingRowData>  $rows  Best rank first
     * @param  array<int, StandingEventData>  $events  The counted final rankings, most recently released first
     */
    public function __construct(
        public int $editionId,
        public StandingView $view,
        public CarbonImmutable $computedAt,
        public string $inputsHash,
        public array $rows,
        public array $events,
        public OverallScoringMethod $method = OverallScoringMethod::Accumulated,
    ) {}

    public function hasTie(): bool
    {
        return array_any($this->rows, fn (StandingRowData $row): bool => $row->tied);
    }

    public function isPercentage(): bool
    {
        return $this->method->isPercentage();
    }
}
