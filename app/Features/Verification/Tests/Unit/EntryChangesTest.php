<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Verification\Support\EntryChanges;

function verificationEntry(int $id, EntryStatus $status = EntryStatus::Competing, ?int $rank = null, ?int $score = null): ResultEntryData
{
    return new ResultEntryData($id, $status, $rank, $score);
}

it('treats the same entries in any order as unchanged', function (): void {
    $before = [verificationEntry(1, rank: 1), verificationEntry(2, rank: 2), verificationEntry(3, EntryStatus::Forfeit)];
    $after = [verificationEntry(3, EntryStatus::Forfeit), verificationEntry(1, rank: 1), verificationEntry(2, rank: 2)];

    expect(EntryChanges::same($before, $after))->toBeTrue();
});

it('sees every kind of change', function (): void {
    $before = [verificationEntry(1, rank: 1, score: 5000), verificationEntry(2, rank: 2)];

    expect(EntryChanges::same($before, [verificationEntry(1, rank: 2, score: 5000), verificationEntry(2, rank: 2)]))->toBeFalse();
    expect(EntryChanges::same($before, [verificationEntry(1, rank: 1, score: 5001), verificationEntry(2, rank: 2)]))->toBeFalse();
    expect(EntryChanges::same($before, [verificationEntry(1, rank: 1), verificationEntry(2, rank: 2)]))->toBeFalse();
    expect(EntryChanges::same($before, [verificationEntry(1, rank: 1, score: 5000), verificationEntry(2, EntryStatus::Disqualified)]))->toBeFalse();
    expect(EntryChanges::same($before, [verificationEntry(1, rank: 1, score: 5000)]))->toBeFalse();
    expect(EntryChanges::same($before, []))->toBeFalse();
});

it('lists the entries that newly take a status', function (): void {
    $before = [verificationEntry(1, rank: 1), verificationEntry(2, EntryStatus::Forfeit), verificationEntry(3, rank: 2), verificationEntry(4, rank: 3)];
    $after = [verificationEntry(1, EntryStatus::Forfeit), verificationEntry(2, EntryStatus::Forfeit), verificationEntry(3, EntryStatus::Disqualified), verificationEntry(4, rank: 1)];

    expect(EntryChanges::becoming($before, $after, EntryStatus::Forfeit))->toBe([1]);
    expect(EntryChanges::becoming($before, $after, EntryStatus::Disqualified))->toBe([3]);
    expect(EntryChanges::becoming($before, $after, EntryStatus::NoShow))->toBe([]);
    expect(EntryChanges::becoming([], $after, EntryStatus::Disqualified))->toBe([3]);
});
