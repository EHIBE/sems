<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions\Engines;

use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\Exceptions\InvalidPageantRankingException;

final readonly class ComputePageantRanking
{
    public const int WEIGHT_TOTAL_HUNDREDTHS = 10000;

    private const int HALF = 5000;

    /**
     * @param  list<int>  $entryIds
     * @param  list<PageantSegmentScoresData>  $segments
     * @return list<PageantPlacementData>
     */
    public function execute(array $entryIds, array $segments): array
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
                $points = $segment->weightHundredths * max(0, $segment->scoresThousandths[$entryId] ?? 0);
                $numerator += $points;
                $contributions[$entryId][$segment->segmentEventId] = self::rounded($points);
            }

            $totals[$entryId] = self::rounded($numerator);
        }

        return $this->ranked($totals, $contributions);
    }

    /**
     * @param  array<int, int>  $totals
     * @param  array<int, array<int, int>>  $contributions
     * @return list<PageantPlacementData>
     */
    private function ranked(array $totals, array $contributions): array
    {
        $order = array_keys($totals);
        usort($order, static fn (int $left, int $right): int => [$totals[$right], $left] <=> [$totals[$left], $right]);

        $placements = [];
        $rank = 0;
        $previous = null;

        foreach ($order as $position => $entryId) {
            if ($totals[$entryId] !== $previous) {
                $rank = $position + 1;
                $previous = $totals[$entryId];
            }

            $placements[] = new PageantPlacementData($entryId, $totals[$entryId], $rank, $contributions[$entryId] ?? []);
        }

        return $placements;
    }

    public static function rounded(int $hundredthsTimesThousandths): int
    {
        return intdiv($hundredthsTimesThousandths + self::HALF, self::WEIGHT_TOTAL_HUNDREDTHS);
    }
}
