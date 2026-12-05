<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Events\DTOs\EventData;
use App\Features\Events\Enums\RoundRule;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;

final readonly class RoundScope
{
    public function __construct(private RoundCatalog $rounds) {}

    public function feedsFinalRanking(EventData $event, RoundData $round): bool
    {
        return $round->kind === RoundKind::Judged && $this->resultRoundId($event, $round) === null;
    }

    /**
     * @return int|null The round id of the result scope: null when the tabulated ranking is the final ranking of the event
     */
    public function resultRoundId(EventData $event, RoundData $round): ?int
    {
        if ($round->isTiebreaker) {
            return $round->id;
        }

        $judged = $this->judgedRounds($event);

        if (count($judged) <= 1) {
            return null;
        }

        $last = $judged[count($judged) - 1];

        return $this->usesLastRound($event->roundRule) && $last->id === $round->id ? null : $round->id;
    }

    /**
     * @return list<RoundData> The judged rounds whose totals the final ranking combines, in sequence order, when the round is the last of an event that sums or weights its rounds. Empty otherwise
     */
    public function combinedRounds(EventData $event, RoundData $round): array
    {
        if (! in_array($event->roundRule, [RoundRule::SumOfRoundScores, RoundRule::WeightedRounds], true) || $this->resultRoundId($event, $round) !== null) {
            return [];
        }

        $judged = $this->judgedRounds($event);

        return count($judged) > 1 ? $judged : [];
    }

    private function usesLastRound(RoundRule $rule): bool
    {
        return in_array($rule, [RoundRule::LastRoundOnly, RoundRule::SumOfRoundScores, RoundRule::WeightedRounds], true);
    }

    /**
     * @return list<RoundData>
     */
    private function judgedRounds(EventData $event): array
    {
        return array_values(array_filter(
            $this->rounds->forEvent($event->id),
            static fn (RoundData $candidate): bool => $candidate->kind === RoundKind::Judged && ! $candidate->isTiebreaker,
        ));
    }
}
