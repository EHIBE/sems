<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Standings\Enums\StandingView;

final readonly class ComputeStandingsInput
{
    /**
     * @param  array<int, StandingTeamInput>  $teams
     * @param  array<int, StandingEventInput>  $events  The counted final rankings, one per event
     * @param  array<int, TieBreakRuleData>  $rules
     * @param  array<int, TieDecisionInput>  $tieDecisions
     * @param  array<int, DeductionInput>  $deductions  The deductions this view applies
     * @param  array<int, AdditionInput>  $additions  The active additions, added to the team total only
     */
    public function __construct(
        public StandingView $view,
        public array $teams,
        public array $events,
        public array $rules,
        public array $tieDecisions,
        public OverallScoringData $scoring = new OverallScoringData(OverallScoringMethod::Accumulated),
        public array $deductions = [],
        public array $additions = [],
    ) {}
}
