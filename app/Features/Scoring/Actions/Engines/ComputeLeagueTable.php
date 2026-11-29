<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Scoring\DTOs\BracketMatchViewData;
use App\Features\Scoring\DTOs\LeagueRowData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\MatchState;

final readonly class ComputeLeagueTable
{
    public const int WIN_POINTS = 3;

    public const int DRAW_POINTS = 1;

    /**
     * @param  list<BracketMatchViewData>  $matches
     * @param  list<int>  $entryIds
     * @return list<LeagueRowData>
     */
    public function execute(array $matches, array $entryIds): array
    {
        $played = array_values(array_filter(
            $matches,
            static fn (BracketMatchViewData $match): bool => $match->bracket === BracketSide::Group && (in_array($match->state, [MatchState::Decided, MatchState::Drawn, MatchState::WhatIf], true)),
        ));
        $totals = $this->totals($played, $entryIds);
        $keys = [];

        foreach ($entryIds as $entryId) {
            $tied = array_filter($entryIds, static fn (int $other): bool => $totals[$other]['points'] === $totals[$entryId]['points']);
            $headToHead = $this->totals(array_values(array_filter($played, static fn (BracketMatchViewData $match): bool => in_array($match->first->entryId, $tied, true) && in_array($match->second->entryId, $tied, true))), $entryIds);
            $keys[$entryId] = [$totals[$entryId]['points'], $headToHead[$entryId]['points'], $totals[$entryId]['for'] - $totals[$entryId]['against'], $totals[$entryId]['for']];
        }

        $order = $entryIds;
        usort($order, static fn (int $left, int $right): int => $keys[$right] <=> $keys[$left]);

        $rows = [];

        foreach ($order as $position => $entryId) {
            $rank = $position > 0 && $keys[$order[$position - 1]] === $keys[$entryId] ? $rows[$position - 1]->rank : $position + 1;
            $total = $totals[$entryId];
            $rows[] = new LeagueRowData($entryId, $rank, $total['played'], $total['won'], $total['drawn'], $total['lost'], $total['for'], $total['against'], $total['points']);
        }

        return $rows;
    }

    /**
     * @param  list<BracketMatchViewData>  $played
     * @param  list<int>  $entryIds
     * @return array<int, array{played: int, won: int, drawn: int, lost: int, for: int, against: int, points: int}>
     */
    private function totals(array $played, array $entryIds): array
    {
        $totals = [];

        foreach ($entryIds as $entryId) {
            $totals[$entryId] = ['played' => 0, 'won' => 0, 'drawn' => 0, 'lost' => 0, 'for' => 0, 'against' => 0, 'points' => 0];
        }

        foreach ($played as $match) {
            foreach ([[$match->first, $match->second], [$match->second, $match->first]] as [$side, $other]) {
                if ($side->entryId === null || ! isset($totals[$side->entryId])) {
                    continue;
                }

                $row = $totals[$side->entryId];
                $isDraw = $match->winnerEntryId === null;
                $isWin = $match->winnerEntryId === $side->entryId;
                $row['played']++;
                $row['won'] += $isWin ? 1 : 0;
                $row['drawn'] += $isDraw ? 1 : 0;
                $row['lost'] += ! $isWin && ! $isDraw ? 1 : 0;
                $row['for'] += $side->scoreThousandths ?? 0;
                $row['against'] += $other->scoreThousandths ?? 0;
                $row['points'] += $isWin ? self::WIN_POINTS : ($isDraw ? self::DRAW_POINTS : 0);
                $totals[$side->entryId] = $row;
            }
        }

        return $totals;
    }
}
