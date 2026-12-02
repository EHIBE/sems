<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Standings\Contracts\PageantAwards;
use App\Features\Standings\DTOs\PageantAwardData;
use App\Features\Verification\Actions\Engines\SuggestAwardPlaces;
use App\Features\Verification\DTOs\AwardSuggestionSetData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;

final readonly class AwardSuggestions
{
    public function __construct(
        private PageantScores $scores,
        private PageantAwards $awards,
        private SuggestAwardPlaces $suggest,
    ) {}

    /**
     * @return list<AwardSuggestionSetData> Each Best in award of the pageant with its suggested order from approved segment scores after deductions
     */
    public function forPageant(EventData $pageant): array
    {
        $awards = $this->awards->forPageant($pageant->id);

        if ($awards === []) {
            return [];
        }

        $official = $this->scores->official($pageant);
        $entryIds = array_map(static fn (EntryData $entry): int => $entry->id, $official->entries);
        $segmentScores = [];

        foreach ($official->segments as $state) {
            if ($state->scores instanceof PageantSegmentScoresData) {
                $segmentScores[$state->segment->id] = $state->scores;
            }
        }

        return array_map(
            fn (PageantAwardData $award): AwardSuggestionSetData => new AwardSuggestionSetData($award, $this->suggest->execute($entryIds, $award->segmentWeights, $segmentScores)),
            $awards,
        );
    }
}
