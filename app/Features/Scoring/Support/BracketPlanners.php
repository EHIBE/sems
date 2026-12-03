<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Scoring\Actions\Engines\PlanDoubleElimination;
use App\Features\Scoring\Actions\Engines\PlanRoundRobin;
use App\Features\Scoring\Actions\Engines\PlanRoundRobinFinal;
use App\Features\Scoring\Actions\Engines\PlanSingleElimination;
use App\Features\Scoring\Contracts\BracketPlanner;

final readonly class BracketPlanners
{
    public function __construct(
        private PlanRoundRobin $roundRobin,
        private PlanSingleElimination $singleElimination,
        private PlanDoubleElimination $doubleElimination,
        private PlanRoundRobinFinal $roundRobinFinal,
    ) {}

    public function for(CompetitionFormat $format): ?BracketPlanner
    {
        return match ($format) {
            CompetitionFormat::RoundRobin => $this->roundRobin,
            CompetitionFormat::SingleElimination => $this->singleElimination,
            CompetitionFormat::DoubleElimination => $this->doubleElimination,
            CompetitionFormat::RoundRobinFinal => $this->roundRobinFinal,
            CompetitionFormat::FinalRankingOnly => null,
        };
    }
}
