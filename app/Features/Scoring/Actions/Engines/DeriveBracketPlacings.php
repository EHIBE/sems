<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\LeagueRowData;
use App\Features\Scoring\Enums\BracketSide;

final readonly class DeriveBracketPlacings
{
    /**
     * @param  list<BracketMatchViewData>  $matches  Every match of a settled knockout bracket, in play order
     * @param  list<int>  $entryIds
     * @param  list<LeagueRowData>  $league  The league table of a round robin and final, empty for a knockout bracket
     * @return array<int, int> The place of each entry, keyed by entry id
     */
    public function execute(array $matches, array $entryIds, array $league = []): array
    {
        if ($league !== []) {
            return $this->finalThenLeague($matches, $league);
        }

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
     * @param  list<LeagueRowData>  $league
     * @return array<int, int> 1 and 2 from the final, then the other teams in league order from 3, sharing the ranks the table shares
     */
    private function finalThenLeague(array $matches, array $league): array
    {
        $final = array_find($matches, static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Final);

        if (! $final instanceof BracketMatchViewData || $final->winnerEntryId === null || $final->loserEntryId === null) {
            return [];
        }

        $places = [$final->winnerEntryId => 1, $final->loserEntryId => 2];
        $others = array_values(array_filter($league, static fn (LeagueRowData $row): bool => ! isset($places[$row->entryId])));

        foreach ($others as $row) {
            $places[$row->entryId] = 3 + count(array_filter($others, static fn (LeagueRowData $other): bool => $other->rank < $row->rank));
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
