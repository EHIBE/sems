<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Editions\Enums\OverallScoringMethod;

final readonly class ComputeStandingsResult
{
    /**
     * @param  array<int, StandingRowData>  $rows  Best rank first
     * @param  array<int, StandingEventData>  $events  The counted final rankings, most recently released first
     */
    public function __construct(
        public array $rows,
        public array $events,
        public OverallScoringMethod $method = OverallScoringMethod::Accumulated,
    ) {}
}
