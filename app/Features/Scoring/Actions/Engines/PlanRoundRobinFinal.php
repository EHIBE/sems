<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\PlannedMatchData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\Enums\BracketSide;

final readonly class PlanRoundRobinFinal implements BracketPlanner
{
    public const string FINAL_NAME = 'Final';

    public function __construct(
        private PlanRoundRobin $league,
    ) {}

    public function execute(BracketPlanInput $input): BracketPlanData
    {
        $league = $this->league->execute($input)->matches;
        $lastRound = $league === [] ? 0 : max(array_map(static fn (PlannedMatchData $match): int => $match->bracketRound, $league));

        return new BracketPlanData([...$league, new PlannedMatchData(
            key: count($league) + 1,
            name: self::FINAL_NAME,
            bracket: BracketSide::Final,
            bracketRound: $lastRound + 1,
            bracketPosition: 1,
            isConditional: false,
            first: PlannedSideData::leagueRank(1),
            second: PlannedSideData::leagueRank(2),
        )]);
    }
}
