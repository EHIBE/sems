<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\EventPointsInput;
use App\Features\Scoring\DTOs\EventPointsResult;
use App\Features\Scoring\Enums\EntryStatus;

final class Ranking
{
    public static function competing(int $entryId, int $rank): EntryResultData
    {
        return new EntryResultData($entryId, EntryStatus::Competing, $rank);
    }

    public static function out(int $entryId, EntryStatus $status = EntryStatus::Forfeit): EntryResultData
    {
        return new EntryResultData($entryId, $status, null);
    }

    /**
     * @return list<EntryResultData>
     */
    public static function ranks(?int ...$ranks): array
    {
        $entries = [];

        foreach (array_values($ranks) as $index => $rank) {
            $entryId = $index + 1;
            $entries[] = $rank === null ? self::out($entryId) : self::competing($entryId, $rank);
        }

        return $entries;
    }

    /**
     * @return array<int, int>
     */
    public static function table(int ...$points): array
    {
        return self::tenths(...array_map(fn (int $value): int => $value * 10, array_values($points)));
    }

    /**
     * @return array<int, int>
     */
    public static function tenths(int ...$tenths): array
    {
        $table = [];

        foreach (array_values($tenths) as $index => $value) {
            $table[$index + 1] = $value;
        }

        return $table;
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<int, int>  $table
     */
    public static function input(
        array $entries,
        array $table,
        TiePolicy $tiePolicy = TiePolicy::Average,
        ForfeitPolicy $forfeitPolicy = ForfeitPolicy::CloseGap,
    ): EventPointsInput {
        return new EventPointsInput($entries, $table, $tiePolicy, $forfeitPolicy);
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<int, int>  $table
     * @param  list<array{int, int|null, int, string|null}>  $rows
     */
    public static function caseOf(
        array $entries,
        array $table,
        array $rows,
        TiePolicy $tiePolicy = TiePolicy::Average,
        ForfeitPolicy $forfeitPolicy = ForfeitPolicy::CloseGap,
    ): RankingCase {
        return new RankingCase(self::input($entries, $table, $tiePolicy, $forfeitPolicy), $rows);
    }

    /**
     * @return list<array{int, int|null, int, string|null}>
     */
    public static function rows(EventPointsResult $result): array
    {
        $rows = [];

        foreach ($result->entries as $entry) {
            $rows[] = [$entry->entryId, $entry->displayedRank, $entry->pointsTenths, $entry->medal?->value];
        }

        return $rows;
    }

    /**
     * @return array<string, array{TiePolicy, ForfeitPolicy}>
     */
    public static function policyPairs(): array
    {
        $pairs = [];

        foreach (TiePolicy::cases() as $tie) {
            foreach (ForfeitPolicy::cases() as $forfeit) {
                $pairs["{$tie->value} with {$forfeit->value}"] = [$tie, $forfeit];
            }
        }

        return $pairs;
    }

    /**
     * @return array<int, int>
     */
    public static function tenthsByEntry(EventPointsResult $result): array
    {
        $byEntry = [];

        foreach ($result->entries as $entry) {
            $byEntry[$entry->entryId] = $entry->pointsTenths;
        }

        return $byEntry;
    }
}
