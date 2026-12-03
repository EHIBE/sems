<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Actions\Engines\ApplyOnePlacePerCollege;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Tests\Support\Scene;

/**
 * @param  list<array{0: int, 1: int|null, 2?: EntryStatus}>  $entries  Entry id, rank and status
 * @return array<int, int|null> The rank of each kept entry keyed by entry id
 */
function collegePlaces(array $entries): array
{
    $kept = new ApplyOnePlacePerCollege()->execute(
        array_map(static fn (array $entry): EntryResultData => new EntryResultData($entry[0], $entry[2] ?? EntryStatus::Competing, $entry[1]), $entries),
        [101 => 1, 102 => 1, 103 => 2, 104 => 3, 105 => 2, 106 => 4],
    );

    return array_column(array_map(static fn (EntryResultData $entry): array => [$entry->entryId, $entry->rank], $kept), 1, 0);
}

it('keeps the best placed entry of each college and moves the colleges below up', function (): void {
    expect(collegePlaces([[101, 1], [102, 2], [103, 3], [104, 4]]))->toBe([101 => 1, 103 => 2, 104 => 3]);
});

it('keeps shared ranks among the colleges that stay', function (): void {
    expect(collegePlaces([[101, 1], [103, 2], [102, 2], [104, 4], [106, 5]]))->toBe([101 => 1, 103 => 2, 104 => 3, 106 => 4])
        ->and(collegePlaces([[101, 1], [102, 1], [103, 3]]))->toBe([101 => 1, 103 => 2]);
});

it('leaves entries that did not compete and their colleges alone', function (): void {
    expect(collegePlaces([[101, 1], [102, null, EntryStatus::Forfeit], [103, 2], [105, 3], [104, 4]]))
        ->toBe([101 => 1, 102 => null, 103 => 2, 104 => 3]);
});

it('gives a college one place and its points in the standings', function (): void {
    $event = new StandingEventInput(
        eventId: 1,
        eventName: 'Chess',
        categoryId: 1,
        categoryName: 'Sports',
        tiePolicy: TiePolicy::Average,
        forfeitPolicy: ForfeitPolicy::CloseGap,
        tenthsByRank: Scene::points(10, 8, 6, 4, 2),
        teamByEntry: [1001 => 1, 1002 => 1, 1003 => 2, 1004 => 3],
        versionId: 10,
        versionNumber: 1,
        corrected: false,
        releasedAt: null,
        entries: [
            new EntryResultData(1001, EntryStatus::Competing, 1),
            new EntryResultData(1002, EntryStatus::Competing, 2),
            new EntryResultData(1003, EntryStatus::Competing, 3),
            new EntryResultData(1004, EntryStatus::Competing, 4),
        ],
        isOnePlacePerCollege: true,
    );

    $result = Scene::compute([$event]);

    expect(array_map(static fn (EventRankData $rank): array => [$rank->teamId, $rank->rank], $result->events[0]->ranks))->toBe([[1, 1], [2, 2], [3, 3]])
        ->and(array_column(array_map(static fn (StandingRowData $row): array => [$row->teamId, $row->totalPointsTenths], $result->rows), 1, 0))->toMatchArray([1 => 100, 2 => 80, 3 => 60]);
});
