<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions\Engines;

use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\Exceptions\InvalidPageantRankingException;

final readonly class ComputePageantRanking
{
    public const int WEIGHT_TOTAL_HUNDREDTHS = 10000;

    /**
     * @param  list<int>  $entryIds
     * @param  list<PageantSegmentScoresData>  $segments
     * @param  list<array<int, int>>  $tiebreakers  Each approved tiebreaker round in order, as pageant entry id to its tiebreaker rank
     * @return list<PageantPlacementData>
     */
    public function execute(array $entryIds, array $segments, array $tiebreakers = []): array
    {
        if ($entryIds === []) {
            throw InvalidPageantRankingException::noEntries();
        }

        $weights = array_sum(array_map(static fn (PageantSegmentScoresData $segment): int => $segment->weightHundredths, $segments));

        if ($weights !== self::WEIGHT_TOTAL_HUNDREDTHS) {
            throw InvalidPageantRankingException::weightsDoNotTotal($weights);
        }

        $totals = [];
        $contributions = [];

        foreach ($entryIds as $entryId) {
            $numerator = 0;

            foreach ($segments as $segment) {
                $numerator += $segment->pointsHundredthsTimesThousandths($entryId);
                $contributions[$entryId][$segment->segmentEventId] = $segment->contributionThousandths($entryId);
            }

            $totals[$entryId] = PageantSegmentScoresData::rounded($numerator);
        }

        return $this->ranked($totals, $contributions, $this->keys($totals, $tiebreakers));
    }

    /**
     * @param  array<int, int>  $totals
     * @param  list<array<int, int>>  $tiebreakers
     * @return array<int, list<int>> Entry id to its sort key: the negated total, then one tiebreaker rank per round that breaks its tie
     */
    private function keys(array $totals, array $tiebreakers): array
    {
        $keys = array_map(static fn (int $total): array => [-$total], $totals);

        foreach ($tiebreakers as $ranks) {
            $breaksTie = $this->isTieGroup($keys, array_keys($ranks));

            foreach ($keys as $entryId => $key) {
                $keys[$entryId][] = $breaksTie ? ($ranks[$entryId] ?? 0) : 0;
            }
        }

        return $keys;
    }

    /**
     * @param  array<int, list<int>>  $keys
     * @param  list<int>  $entryIds
     */
    private function isTieGroup(array $keys, array $entryIds): bool
    {
        $first = $keys[$entryIds[0] ?? 0] ?? null;

        if ($first === null || count($entryIds) < 2) {
            return false;
        }

        $sharing = array_keys(array_filter($keys, static fn (array $key): bool => $key === $first));
        sort($sharing);
        sort($entryIds);

        return $sharing === $entryIds;
    }

    /**
     * @param  array<int, int>  $totals
     * @param  array<int, array<int, int>>  $contributions
     * @param  array<int, list<int>>  $keys
     * @return list<PageantPlacementData>
     */
    private function ranked(array $totals, array $contributions, array $keys): array
    {
        $order = array_keys($totals);
        usort($order, static fn (int $left, int $right): int => [$keys[$left], $left] <=> [$keys[$right], $right]);

        $placements = [];
        $rank = 0;
        $previous = null;

        foreach ($order as $position => $entryId) {
            if ($keys[$entryId] !== $previous) {
                $rank = $position + 1;
                $previous = $keys[$entryId];
            }

            $placements[] = new PageantPlacementData($entryId, $totals[$entryId], $rank, $contributions[$entryId] ?? []);
        }

        return $placements;
    }
}
