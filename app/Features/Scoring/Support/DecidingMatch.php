<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\BracketSide;

final readonly class DecidingMatch
{
    /**
     * @param  array<int, RoundData>  $eventRounds  Every round of the event the match belongs to
     */
    public static function is(RoundData $round, array $eventRounds): bool
    {
        if (in_array($round->bracket, [BracketSide::Final, BracketSide::GrandFinal], true)) {
            return true;
        }

        if ($round->bracket !== BracketSide::Winners || array_any($eventRounds, static fn (RoundData $other): bool => $other->bracket === BracketSide::GrandFinal)) {
            return false;
        }

        return array_all($eventRounds, static fn (RoundData $other): bool => $other->bracket !== BracketSide::Winners || $other->bracketRound <= $round->bracketRound);
    }
}
