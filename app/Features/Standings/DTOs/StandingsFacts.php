<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\DTOs\TieBreakRuleData;

final readonly class StandingsFacts
{
    /**
     * @param  array<int, StandingDepartmentInput>  $departments  Every department with an entry in a scored event of the edition
     * @param  array<int, ScoredEventFacts>  $events  Scored events of the edition keyed by event id
     * @param  array<int, TieBreakRuleData>  $rules
     * @param  array<int, TieDecisionInput>  $tieDecisions
     */
    public function __construct(
        public int $editionId,
        public array $departments,
        public array $events,
        public array $rules,
        public array $tieDecisions,
        public OverallScoringData $scoring,
    ) {}
}
