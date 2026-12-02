<?php

declare(strict_types=1);

use App\Features\Verification\Actions\Engines\SuggestAwardPlaces;
use App\Features\Verification\DTOs\AwardSuggestionData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;

const BEST_VIDEO = 41;
const BEST_INTERVIEW = 42;
const BEST_SPEECH = 43;

/**
 * @return array<int, PageantSegmentScoresData>
 */
function advocacyScores(): array
{
    return [
        BEST_VIDEO => new PageantSegmentScoresData(BEST_VIDEO, 240, [1 => 90_000, 2 => 80_000, 3 => 85_000]),
        BEST_INTERVIEW => new PageantSegmentScoresData(BEST_INTERVIEW, 420, [1 => 70_000, 2 => 90_000, 3 => 85_000]),
        BEST_SPEECH => new PageantSegmentScoresData(BEST_SPEECH, 600, [1 => 80_000, 2 => 80_000, 3 => 82_500], [3 => 85_000]),
    ];
}

/**
 * @param  list<AwardSuggestionData>  $suggestions
 * @return array<int, array{int, int}>
 */
function suggestionOrder(array $suggestions): array
{
    $order = [];

    foreach ($suggestions as $suggestion) {
        $order[$suggestion->entryId] = [$suggestion->rank, $suggestion->scoreThousandths];
    }

    return $order;
}

it('weighs the linked segment scores after deductions, 20 video, 20 interview and 60 speech, into places', function (): void {
    $suggestions = (new SuggestAwardPlaces)->execute([1, 2, 3], [BEST_VIDEO => 2000, BEST_INTERVIEW => 2000, BEST_SPEECH => 6000], advocacyScores());

    expect(suggestionOrder($suggestions))->toBe([3 => [1, 83_500], 2 => [2, 82_000], 1 => [3, 80_000]]);
});

it('shares a place between equal weighted scores', function (): void {
    $suggestions = (new SuggestAwardPlaces)->execute([1, 2, 3], [BEST_VIDEO => 5000, BEST_INTERVIEW => 5000], advocacyScores());

    expect(suggestionOrder($suggestions))->toBe([2 => [1, 85_000], 3 => [1, 85_000], 1 => [3, 80_000]]);
});

it('suggests nothing while a linked segment has no approved score', function (): void {
    $scores = advocacyScores();
    unset($scores[BEST_SPEECH]);

    expect((new SuggestAwardPlaces)->execute([1, 2, 3], [BEST_VIDEO => 2000, BEST_INTERVIEW => 2000, BEST_SPEECH => 6000], $scores))->toBe([]);
});
