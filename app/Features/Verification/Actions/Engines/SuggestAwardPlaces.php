<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions\Engines;

use App\Features\Verification\DTOs\AwardSuggestionData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;

final readonly class SuggestAwardPlaces
{
    /**
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $segmentWeights  Segment event id to its weight in hundredths, totalling 100
     * @param  array<int, PageantSegmentScoresData>  $segmentScores  Segment event id to its approved scores after segment deductions
     * @return list<AwardSuggestionData> Every entry by its weighted score, equal scores sharing a rank; empty while a linked segment has no approved score
     */
    public function execute(array $entryIds, array $segmentWeights, array $segmentScores): array
    {
        if ($entryIds === [] || $segmentWeights === [] || array_diff_key($segmentWeights, $segmentScores) !== []) {
            return [];
        }

        $scores = [];

        foreach ($entryIds as $entryId) {
            $numerator = 0;

            foreach ($segmentWeights as $segmentId => $weight) {
                $numerator += $weight * $segmentScores[$segmentId]->scoreThousandths($entryId);
            }

            $scores[$entryId] = PageantSegmentScoresData::rounded($numerator);
        }

        uksort($scores, static fn (int $left, int $right): int => [$scores[$right], $left] <=> [$scores[$left], $right]);

        $suggestions = [];
        $rank = 0;
        $position = 0;
        $previous = null;

        foreach ($scores as $entryId => $score) {
            $position++;

            if ($score !== $previous) {
                $rank = $position;
                $previous = $score;
            }

            $suggestions[] = new AwardSuggestionData($entryId, $score, $rank);
        }

        return $suggestions;
    }
}
