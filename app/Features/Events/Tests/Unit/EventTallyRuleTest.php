<?php

declare(strict_types=1);

use App\Features\Events\DTOs\EventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;

function tallyEvent(bool $isScored = true, ?int $parentEventId = null, bool $releasesResults = true, bool $isPageant = false): EventData
{
    return new EventData(
        id: 9,
        editionId: 1,
        categoryId: 3,
        categoryName: 'Socio-Cultural',
        name: 'Hiyas ng NDDU: Binibini',
        scoringFormat: ScoringFormat::Rubric,
        isScored: $isScored,
        isJudged: $parentEventId !== null,
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        roundRule: RoundRule::None,
        releaseDelayOverride: null,
        officialVersionId: null,
        lockedAt: null,
        isPageant: $isPageant,
        parentEventId: $parentEventId,
        segmentWeightHundredths: $parentEventId === null ? null : 600,
        releasesResults: $releasesResults,
    );
}

it('counts a scored event and a pageant toward the standings', function (bool $isPageant): void {
    expect(tallyEvent(isPageant: $isPageant)->countsTowardStandings())->toBeTrue()
        ->and(tallyEvent(isPageant: $isPageant)->releasesPublicly())->toBeTrue();
})->with([false, true]);

it('keeps a segment out of the standings and the public release even when it is scored', function (): void {
    $segment = tallyEvent(parentEventId: 4);

    expect($segment->isSegment())->toBeTrue()
        ->and($segment->countsTowardStandings())->toBeFalse()
        ->and($segment->releasesPublicly())->toBeFalse();
});

it('keeps an unscored event out of the standings', function (): void {
    expect(tallyEvent(isScored: false)->countsTowardStandings())->toBeFalse();
});

it('still counts an event that never releases its result publicly', function (): void {
    $hidden = tallyEvent(releasesResults: false);

    expect($hidden->countsTowardStandings())->toBeTrue()
        ->and($hidden->releasesPublicly())->toBeFalse();
});
