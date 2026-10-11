<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\TieDecisionInput;

final readonly class StandingsCase
{
    /**
     * @param  array<int, StandingEventInput>  $events
     * @param  array<int, TieBreakRuleData>|null  $rules
     * @param  array<string, array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}>  $expected  Rows in the order the standings list them
     * @param  array<int, TieDecisionInput>  $decisions
     */
    public function __construct(
        public array $events,
        public array $expected,
        public ?array $rules = null,
        public array $decisions = [],
    ) {}

    public function result(): ComputeStandingsResult
    {
        return Scene::compute($this->events, $this->rules, $this->decisions);
    }

    /**
     * @return array<string, array{rank: int, points: int, gold: int, silver: int, bronze: int, events: int, forfeits: int, tied: bool}>
     */
    public function actual(): array
    {
        return Scene::summary($this->result());
    }
}
