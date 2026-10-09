<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryPointsData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\EventPointsInput;
use App\Features\Scoring\DTOs\EventPointsResult;
use App\Features\Scoring\Enums\Medal;
use App\Features\Scoring\Exceptions\InvalidRankingException;

final readonly class ComputeEventPoints
{
    public function execute(EventPointsInput $input): EventPointsResult
    {
        $this->guardTable($input->tenthsByRank);

        $entries = $this->indexById($input->entries);
        $enteredRanks = $this->enteredRanks($entries);
        $displayedRanks = match ($input->forfeitPolicy) {
            ForfeitPolicy::CloseGap => $this->closeGaps($enteredRanks),
            ForfeitPolicy::KeepRank => $enteredRanks,
        };
        $tenths = $this->tenthsByEntry($displayedRanks, $input->tenthsByRank, $input->tiePolicy);

        return new EventPointsResult($this->arrange($entries, $displayedRanks, $tenths));
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     */
    private function guardTable(array $tenthsByRank): void
    {
        ksort($tenthsByRank);

        foreach ($tenthsByRank as $rank => $tenths) {
            if ($tenths < 0) {
                throw InvalidRankingException::negativePoints($rank, $tenths);
            }
        }
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @return array<int, EntryResultData>
     */
    private function indexById(array $entries): array
    {
        $indexed = [];

        foreach ($entries as $entry) {
            if (isset($indexed[$entry->entryId])) {
                throw InvalidRankingException::duplicateEntry($entry->entryId);
            }

            $indexed[$entry->entryId] = $entry;
        }

        ksort($indexed);

        return $indexed;
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @return array<int, int>
     */
    private function enteredRanks(array $entries): array
    {
        $entryCount = count($entries);
        $ranks = [];

        foreach ($entries as $entryId => $entry) {
            if ($entry->status->isCompeting()) {
                $ranks[$entryId] = $this->validRank($entry, $entryCount);
            }
        }

        return $ranks;
    }

    private function validRank(EntryResultData $entry, int $entryCount): int
    {
        $rank = $entry->rank;

        if ($rank === null) {
            throw InvalidRankingException::missingRank($entry->entryId);
        }

        if ($rank < 1) {
            throw InvalidRankingException::rankBelowOne($entry->entryId, $rank);
        }

        if ($rank > $entryCount) {
            throw InvalidRankingException::rankBeyondEntries($entry->entryId, $rank, $entryCount);
        }

        return $rank;
    }

    /**
     * @param  array<int, int>  $ranks
     * @return array<int, int>
     */
    private function closeGaps(array $ranks): array
    {
        $closed = [];
        $previousRank = null;
        $assigned = 0;

        foreach ($this->orderedByRank($ranks) as $position => $entryId) {
            $rank = $ranks[$entryId];

            if ($rank !== $previousRank) {
                $assigned = $position + 1;
                $previousRank = $rank;
            }

            $closed[$entryId] = $assigned;
        }

        return $closed;
    }

    /**
     * @param  array<int, int>  $ranks
     * @return list<int>
     */
    private function orderedByRank(array $ranks): array
    {
        $entryIds = array_keys($ranks);

        usort($entryIds, fn (int $left, int $right): int => [$ranks[$left], $left] <=> [$ranks[$right], $right]);

        return $entryIds;
    }

    /**
     * @param  array<int, int>  $displayedRanks
     * @param  array<int, int>  $tenthsByRank
     * @return array<int, int>
     */
    private function tenthsByEntry(array $displayedRanks, array $tenthsByRank, TiePolicy $policy): array
    {
        $groups = [];

        foreach ($displayedRanks as $entryId => $rank) {
            $groups[$rank][] = $entryId;
        }

        $tenths = [];

        foreach ($groups as $rank => $entryIds) {
            $groupTenths = $this->groupTenths($rank, count($entryIds), $tenthsByRank, $policy);

            foreach ($entryIds as $entryId) {
                $tenths[$entryId] = $groupTenths;
            }
        }

        return $tenths;
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     */
    private function groupTenths(int $rank, int $size, array $tenthsByRank, TiePolicy $policy): int
    {
        return match ($policy) {
            TiePolicy::Average => $this->averageTenths($rank, $size, $tenthsByRank),
            TiePolicy::ShareHigher => $tenthsByRank[$rank] ?? 0,
            TiePolicy::ShareLower => $tenthsByRank[$rank + $size - 1] ?? 0,
        };
    }

    /**
     * @param  array<int, int>  $tenthsByRank
     */
    private function averageTenths(int $rank, int $size, array $tenthsByRank): int
    {
        $sum = 0;

        for ($offset = 0; $offset < $size; $offset++) {
            $sum += $tenthsByRank[$rank + $offset] ?? 0;
        }

        return intdiv(2 * $sum + $size, 2 * $size);
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     * @param  array<int, int>  $displayedRanks
     * @param  array<int, int>  $tenths
     * @return list<EntryPointsData>
     */
    private function arrange(array $entries, array $displayedRanks, array $tenths): array
    {
        $arranged = [];

        foreach ($this->orderedByRank($displayedRanks) as $entryId) {
            $rank = $displayedRanks[$entryId];

            $arranged[] = new EntryPointsData(
                entryId: $entryId,
                status: $entries[$entryId]->status,
                displayedRank: $rank,
                pointsTenths: $tenths[$entryId],
                medal: Medal::forRank($rank),
            );
        }

        foreach ($entries as $entryId => $entry) {
            if (! isset($displayedRanks[$entryId])) {
                $arranged[] = new EntryPointsData($entryId, $entry->status, null, 0, null);
            }
        }

        return $arranged;
    }
}
