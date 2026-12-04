<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions\Engines;

use App\Features\Verification\DTOs\PageantSegmentScoresData;

final readonly class ComputePageantFinalists
{
    /**
     * @param  list<int>  $entryIds
     * @param  list<PageantSegmentScoresData>  $segments  The segments in order. A segment with a cut size closes a stage, so every cut in the list counts
     * @return array{survivors: list<int>, eliminated: list<array<int, int>>, nextIndex: int} The entries still in the field, each stage's cut entries with their stage score (the earliest stage first), and the index of the first segment after the last cut. A cut keeps every entry tied with the entry at the line, and a cut at or above the field keeps everyone
     */
    public function execute(array $entryIds, array $segments): array
    {
        $alive = $entryIds;
        $eliminated = [];
        $start = 0;

        foreach ($segments as $index => $segment) {
            if ($segment->cutSize === null) {
                continue;
            }

            $stage = array_slice($segments, $start, $index - $start + 1);
            $totals = [];

            foreach ($alive as $entryId) {
                $totals[$entryId] = PageantSegmentScoresData::stageTotal($stage, $entryId);
            }

            $kept = $this->kept($totals, $segment->cutSize);
            $out = array_diff_key($totals, array_flip($kept));

            if ($out !== []) {
                $eliminated[] = $out;
            }

            $alive = $kept;
            $start = $index + 1;
        }

        return ['survivors' => $alive, 'eliminated' => $eliminated, 'nextIndex' => $start];
    }

    /**
     * @param  array<int, int>  $totals
     * @return list<int>
     */
    private function kept(array $totals, int $size): array
    {
        if ($size >= count($totals)) {
            return array_keys($totals);
        }

        $scores = array_values($totals);
        rsort($scores);
        $line = $scores[$size - 1];

        return array_keys(array_filter($totals, static fn (int $total): bool => $total >= $line));
    }
}
