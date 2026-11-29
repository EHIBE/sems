<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\Enums\BracketSide;

final readonly class DeriveBracketPlacings
{
    /**
     * @param  list<BracketMatchViewData>  $matches  Every match of a settled knockout bracket, in play order
     * @param  list<int>  $entryIds
     * @return array<int, int> The place of each entry, keyed by entry id
     */
    public function execute(array $matches, array $entryIds): array
    {
        $decider = $this->decider($matches);

        if (! $decider instanceof BracketMatchViewData || $decider->winnerEntryId === null || $decider->loserEntryId === null) {
            return [];
        }

        $places = [$decider->winnerEntryId => 1, $decider->loserEntryId => 2];
        $third = array_find($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::ThirdPlace);

        if ($third instanceof BracketMatchViewData && $third->winnerEntryId !== null && $third->loserEntryId !== null) {
            $places[$third->winnerEntryId] = 3;
            $places[$third->loserEntryId] = 4;
        }

        $outIn = $this->eliminationRounds($matches, $entryIds, $places);
        $placed = count($places);

        foreach ($outIn as $entryId => $round) {
            $places[$entryId] = $placed + 1 + count(array_filter($outIn, static fn (int $other): bool => $other > $round));
        }

        return $places;
    }

    /**
     * @param  list<BracketMatchViewData>  $matches
     */
    private function decider(array $matches): ?BracketMatchViewData
    {
        $decided = array_filter($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::GrandFinal && $match->winnerEntryId !== null);

        if ($decided !== []) {
            return $decided[array_key_last($decided)];
        }

        $winners = array_filter($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Winners);

        return $winners === [] ? null : $winners[array_key_last($winners)];
    }

    /**
     * @param  list<BracketMatchViewData>  $matches
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $places
     * @return array<int, int> The bracket round each unplaced entry went out in, keyed by entry id
     */
    private function eliminationRounds(array $matches, array $entryIds, array $places): array
    {
        $isDouble = array_any($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Losers);
        $eliminating = $isDouble ? BracketSide::Losers : BracketSide::Winners;
        $rounds = [];

        foreach ($entryIds as $entryId) {
            if (isset($places[$entryId])) {
                continue;
            }

            $out = array_find($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === $eliminating && $match->loserEntryId === $entryId);
            $rounds[$entryId] = $out->bracketRound ?? 0;
        }

        return $rounds;
    }
}
