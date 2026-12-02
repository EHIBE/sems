<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\PlannedMatchData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;

final class PlanRounds
{
    /**
     * @return list<RoundData> Unsaved rounds whose ids are the plan keys
     */
    public static function from(BracketPlanData $plan, int $eventId): array
    {
        return array_map(static fn (PlannedMatchData $match): RoundData => new RoundData(
            id: $match->key,
            eventId: $eventId,
            name: $match->name,
            sequence: $match->key,
            kind: RoundKind::Informational,
            officialVersionId: null,
            entryOrder: [],
            format: RoundFormat::Match,
            sides: $match->first->leagueRank === null ? [self::side(RoundSideData::FIRST, $match->first), self::side(RoundSideData::SECOND, $match->second)] : [],
            bracket: $match->bracket,
            bracketRound: $match->bracketRound,
            bracketPosition: $match->bracketPosition,
            isConditional: $match->isConditional,
        ), $plan->matches);
    }

    private static function side(int $side, PlannedSideData $planned): RoundSideData
    {
        return new RoundSideData($side, $planned->entryId, $planned->sourceKey, $planned->sourceOutcome);
    }
}
