<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

final readonly class TrimmedMeanDrops
{
    public const int MINIMUM_JUDGES = 3;

    /**
     * @param  array<int, int>  $totals  The total of one entry keyed by judge assignment id
     * @return list<int> The assignment ids of the one lowest and the one highest total, the lowest id first when totals tie. Empty under the minimum of judges
     */
    public static function of(array $totals): array
    {
        if (count($totals) < self::MINIMUM_JUDGES) {
            return [];
        }

        $judgeIds = array_keys($totals);
        usort($judgeIds, static fn (int $left, int $right): int => [$totals[$left], $left] <=> [$totals[$right], $right]);

        return [$judgeIds[0], $judgeIds[count($judgeIds) - 1]];
    }
}
