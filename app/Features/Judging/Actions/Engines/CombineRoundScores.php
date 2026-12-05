<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions\Engines;

use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\DTOs\RoundScoreInput;
use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;

final readonly class CombineRoundScores
{
    public const int WEIGHT_TOTAL = 100;

    /**
     * @param  list<int>  $entryIds
     * @param  list<RoundScoreInput>  $rounds
     * @return list<TabulatedEntry> Best rank first. Under sum_of_round_scores the total is the sum of the round totals, under weighted_rounds the sum of each round total times its weight over 100
     */
    public function execute(RoundRule $rule, array $entryIds, array $rounds): array
    {
        if ($entryIds === []) {
            throw InvalidTabulationInputException::noEntries();
        }

        if ($rounds === []) {
            throw InvalidTabulationInputException::noRounds();
        }

        $isWeighted = $rule === RoundRule::WeightedRounds;

        if ($isWeighted) {
            $this->guardWeights($rounds);
        }

        $numerators = [];

        foreach ($entryIds as $entryId) {
            $numerators[$entryId] = 0;

            foreach ($rounds as $round) {
                $numerators[$entryId] += ($round->totalsThousandths[$entryId] ?? 0) * ($isWeighted ? ($round->weight ?? 0) : 1);
            }
        }

        return $this->ranked($numerators, $isWeighted ? self::WEIGHT_TOTAL : 1);
    }

    /**
     * @param  list<RoundScoreInput>  $rounds
     */
    private function guardWeights(array $rounds): void
    {
        $total = array_sum(array_map(static fn (RoundScoreInput $round): int => $round->weight ?? 0, $rounds));

        if ($total !== self::WEIGHT_TOTAL) {
            throw InvalidTabulationInputException::roundWeightsDoNotTotal($total, self::WEIGHT_TOTAL);
        }
    }

    /**
     * @param  array<int, int>  $numerators
     * @return list<TabulatedEntry>
     */
    private function ranked(array $numerators, int $divisor): array
    {
        $entryIds = array_keys($numerators);
        usort($entryIds, static fn (int $left, int $right): int => [$numerators[$right], $left] <=> [$numerators[$left], $right]);

        $ranks = [];
        $previous = null;
        $rank = 0;

        foreach ($entryIds as $position => $entryId) {
            if ($numerators[$entryId] !== $previous) {
                $rank = $position + 1;
                $previous = $numerators[$entryId];
            }

            $ranks[$entryId] = $rank;
        }

        $sizes = array_count_values($ranks);

        return array_map(
            static fn (int $entryId): TabulatedEntry => new TabulatedEntry(
                entryId: $entryId,
                numerator: $numerators[$entryId],
                totalThousandths: intdiv(2 * $numerators[$entryId] + $divisor, 2 * $divisor),
                rank: $ranks[$entryId],
                isTied: $sizes[$ranks[$entryId]] > 1,
            ),
            $entryIds,
        );
    }
}
