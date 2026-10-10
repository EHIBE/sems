<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Scoring\Actions\Engines\ValidateRanking;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Verification\Support\RankAdjuster;

/**
 * @param  list<ResultEntryData>  $entries
 * @return array<int, string>
 */
function verificationPlacements(array $entries): array
{
    $placements = [];

    foreach ($entries as $entry) {
        $placements[$entry->eventEntryId] = $entry->status->isCompeting() ? (string) $entry->rank : $entry->status->value;
    }

    return $placements;
}

/**
 * @param  list<ResultEntryData>  $entries
 */
function verificationViolations(array $entries, ForfeitPolicy $policy): int
{
    $results = array_map(static fn (ResultEntryData $entry): EntryResultData => new EntryResultData($entry->eventEntryId, $entry->status, $entry->rank), $entries);

    return count(new ValidateRanking()->execute(new ValidateRankingInput($results, $policy)));
}

/**
 * @return list<ResultEntryData>
 */
function verificationFive(): array
{
    $entries = [];

    foreach ([1, 2, 3, 4, 5] as $id) {
        $entries[] = new ResultEntryData($id, EntryStatus::Competing, $id, $id * 1000);
    }

    return $entries;
}

it('closes the gap below an entry that stops competing when the event closes gaps', function (EntryStatus $status): void {
    $adjusted = RankAdjuster::withStatus(verificationFive(), 2, $status, ForfeitPolicy::CloseGap);

    expect(verificationPlacements($adjusted))->toBe([1 => '1', 2 => $status->value, 3 => '2', 4 => '3', 5 => '4']);
    expect(verificationViolations($adjusted, ForfeitPolicy::CloseGap))->toBe(0);
})->with([
    'forfeit' => EntryStatus::Forfeit,
    'disqualified' => EntryStatus::Disqualified,
    'no show' => EntryStatus::NoShow,
]);

it('keeps the ranks of the others when the event keeps ranks', function (): void {
    $adjusted = RankAdjuster::withStatus(verificationFive(), 2, EntryStatus::Forfeit, ForfeitPolicy::KeepRank);

    expect(verificationPlacements($adjusted))->toBe([1 => '1', 2 => 'forfeit', 3 => '3', 4 => '4', 5 => '5']);
    expect(verificationViolations($adjusted, ForfeitPolicy::KeepRank))->toBe(0);
});

it('keeps ties together when it closes the gap', function (): void {
    $entries = [
        new ResultEntryData(1, EntryStatus::Competing, 1, null),
        new ResultEntryData(2, EntryStatus::Competing, 2, null),
        new ResultEntryData(3, EntryStatus::Competing, 2, null),
        new ResultEntryData(4, EntryStatus::Competing, 4, null),
    ];

    $adjusted = RankAdjuster::withStatus($entries, 1, EntryStatus::Disqualified, ForfeitPolicy::CloseGap);

    expect(verificationPlacements($adjusted))->toBe([1 => 'disqualified', 2 => '1', 3 => '1', 4 => '3']);
    expect(verificationViolations($adjusted, ForfeitPolicy::CloseGap))->toBe(0);
});

it('closes the gap when the last entry stops competing too and leaves earlier non-competing entries alone', function (): void {
    $entries = [
        new ResultEntryData(1, EntryStatus::Competing, 1, null),
        new ResultEntryData(2, EntryStatus::Forfeit, null, null),
        new ResultEntryData(3, EntryStatus::Competing, 2, null),
    ];

    $adjusted = RankAdjuster::withStatus($entries, 3, EntryStatus::NoShow, ForfeitPolicy::CloseGap);

    expect(verificationPlacements($adjusted))->toBe([1 => '1', 2 => 'forfeit', 3 => 'no_show']);
    expect($adjusted[2]->rank)->toBeNull();
});

it('keeps the raw score of the entry that stops competing and leaves the input untouched', function (): void {
    $entries = verificationFive();

    $adjusted = RankAdjuster::withStatus($entries, 3, EntryStatus::Forfeit, ForfeitPolicy::CloseGap);

    expect($adjusted[2]->rawScoreThousandths)->toBe(3000);
    expect($entries[2]->status)->toBe(EntryStatus::Competing);
    expect($entries[2]->rank)->toBe(3);
});

it('can put an entry back to competing without losing its rank', function (): void {
    $entries = [
        new ResultEntryData(1, EntryStatus::Competing, 1, null),
        new ResultEntryData(2, EntryStatus::Competing, 2, null),
    ];

    $adjusted = RankAdjuster::withStatus($entries, 2, EntryStatus::Competing, ForfeitPolicy::KeepRank);

    expect(verificationPlacements($adjusted))->toBe([1 => '1', 2 => '2']);
});
