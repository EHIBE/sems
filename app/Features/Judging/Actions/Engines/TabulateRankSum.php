<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions\Engines;

use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;

final readonly class TabulateRankSum
{
    public function __construct(
        private TabulateAverage $average,
    ) {}

    public function execute(TabulationInput $input): TabulationResult
    {
        $overall = $this->average->execute($input);
        $rankSums = $this->rankSums($input);

        $entries = $overall->entries;

        usort(
            $entries,
            static fn (TabulatedEntry $left, TabulatedEntry $right): int => [$rankSums[$left->entryId], $right->numerator, $left->entryId]
                <=> [$rankSums[$right->entryId], $left->numerator, $right->entryId],
        );

        return new TabulationResult($this->ranked($entries, $rankSums), $overall->judgeCount, $overall->denominator);
    }

    /**
     * @return array<int, int> The sum of every judge's own rank, keyed by entry id
     */
    private function rankSums(TabulationInput $input): array
    {
        $sums = [];

        foreach ($input->sheets as $sheet) {
            $own = $this->average->execute(new TabulationInput($input->entryIds, $input->criteria, $input->scaleMaxThousandths, [$sheet]));

            foreach ($own->entries as $entry) {
                $sums[$entry->entryId] = ($sums[$entry->entryId] ?? 0) + $entry->rank;
            }
        }

        return $sums;
    }

    /**
     * @param  list<TabulatedEntry>  $entries  Sorted by rank sum, then by the higher total
     * @param  array<int, int>  $rankSums
     * @return list<TabulatedEntry>
     */
    private function ranked(array $entries, array $rankSums): array
    {
        $ranks = [];
        $previous = null;
        $rank = 0;

        foreach ($entries as $position => $entry) {
            $key = [$rankSums[$entry->entryId], $entry->numerator];

            if ($key !== $previous) {
                $rank = $position + 1;
                $previous = $key;
            }

            $ranks[$entry->entryId] = $rank;
        }

        $sizes = array_count_values($ranks);

        return array_map(
            static fn (TabulatedEntry $entry): TabulatedEntry => new TabulatedEntry(
                entryId: $entry->entryId,
                numerator: $entry->numerator,
                totalThousandths: $entry->totalThousandths,
                rank: $ranks[$entry->entryId],
                isTied: $sizes[$ranks[$entry->entryId]] > 1,
                rankSum: $rankSums[$entry->entryId],
            ),
            $entries,
        );
    }
}
