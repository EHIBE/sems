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

        $judged = array_values(array_filter(
            $this->rounds->forEvent($event->id),
            static fn (RoundData $candidate): bool => $candidate->kind === RoundKind::Judged && ! $candidate->isTiebreaker,
        ));

        if (count($judged) <= 1) {
            return null;
        }

        $last = $judged[count($judged) - 1];

        return $event->roundRule === RoundRule::LastRoundOnly && $last->id === $round->id ? null : $round->id;
    }
}
