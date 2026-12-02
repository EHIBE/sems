<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

use App\Features\Scoring\DTOs\LeagueRowData;

final class LeagueFinal
{
    public const string TIE_PLACEHOLDER = 'Waiting for the league tie';

    public static function placeholder(int $rank): string
    {
        return 'League rank '.$rank;
    }

    /**
     * @param  list<LeagueRowData>  $rows  The league table in order
     * @return list<int> League ranks 1 and 2 in order, or none while a tie leaves the finalists open
     */
    public static function finalists(array $rows): array
    {
        if (count($rows) < 2 || (isset($rows[2]) && $rows[2]->rank === $rows[1]->rank)) {
            return [];
        }

        return [$rows[0]->entryId, $rows[1]->entryId];
    }

    /**
     * @param  list<LeagueRowData>  $rows
     * @return list<int> The entries certain to play the final while a tie leaves the other place open
     */
    public static function certain(array $rows): array
    {
        $cut = $rows[1]->rank ?? 0;

        return array_values(array_map(static fn (LeagueRowData $row): int => $row->entryId, array_filter($rows, static fn (LeagueRowData $row): bool => $row->rank < $cut)));
    }

    /**
     * @param  list<LeagueRowData>  $rows
     * @return list<int> Every entry that may play the final: the certain ones and those tied for the last place in it
     */
    public static function candidates(array $rows): array
    {
        $cut = $rows[1]->rank ?? 0;

        return array_values(array_map(static fn (LeagueRowData $row): int => $row->entryId, array_filter($rows, static fn (LeagueRowData $row): bool => $row->rank <= $cut)));
    }
}
