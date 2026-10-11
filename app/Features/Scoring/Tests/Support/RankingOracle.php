<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryResultData;

final class RankingOracle
{
    /**
     * @param  list<EntryResultData>  $entries
     * @param  array<int, int>  $table
     * @return array<int, array{int|null, int}>
     */
    public static function expected(array $entries, array $table, TiePolicy $tie, ForfeitPolicy $forfeit): array
    {
        $displayed = self::displayedRanks($entries, $forfeit);
        $groupSizes = array_count_values($displayed);
        $expected = [];

        foreach ($entries as $entry) {
            $rank = $displayed[$entry->entryId] ?? null;

            $expected[$entry->entryId] = [
                $rank,
                $rank === null ? 0 : self::tenths($rank, $groupSizes[$rank], $table, $tie),
            ];
        }

        return $expected;
    }

    public static function roundedMean(int $sum, int $size): int
    {
        return intdiv($sum, $size) + (2 * ($sum % $size) >= $size ? 1 : 0);
    }

    /**
     * @param  list<EntryResultData>  $entries
     * @return array<int, int>
     */
    private static function displayedRanks(array $entries, ForfeitPolicy $forfeit): array
    {
        $entered = [];

        foreach ($entries as $entry) {
            if ($entry->status->isCompeting() && $entry->rank !== null) {
                $entered[$entry->entryId] = $entry->rank;
            }
        }

        if ($forfeit === ForfeitPolicy::KeepRank) {
            return $entered;
        }

        $displayed = [];

        foreach ($entered as $entryId => $rank) {
            $displayed[$entryId] = 1 + count(array_filter($entered, fn (int $other): bool => $other < $rank));
        }

        return $displayed;
    }

    /**
     * @param  array<int, int>  $table
     */
    private static function tenths(int $rank, int $size, array $table, TiePolicy $tie): int
    {
        $rows = [];

        for ($place = $rank; $place < $rank + $size; $place++) {
            $rows[] = $table[$place] ?? 0;
        }

        return match ($tie) {
            TiePolicy::Average => self::roundedMean(array_sum($rows), $size),
            TiePolicy::ShareHigher => $rows[0],
            TiePolicy::ShareLower => $rows[$size - 1],
        };
    }
}
