<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Standings\Enums\DeliberationStatus;

final readonly class StandingsFacts
{
    /**
     * @param  array<int, StandingTeamInput>  $teams  Every team with an entry in a scored event of the edition
     * @param  array<int, ScoredEventFacts>  $events  Scored events of the edition keyed by event id
     * @param  array<int, TieBreakRuleData>  $rules
     * @param  array<int, TieDecisionInput>  $tieDecisions
     * @param  array<int, DeductionInput>  $deductions  The active deductions of the edition
     * @param  array<int, AdditionInput>  $additions  The active additions of the edition
     */
    public function __construct(
        public int $editionId,
        public array $teams,
        public array $events,
        public array $rules,
        public array $tieDecisions,
        public OverallScoringData $scoring,
        public DeliberationStatus $deliberation = DeliberationStatus::NotStarted,
        public array $deductions = [],
        public array $additions = [],
    ) {}
}
