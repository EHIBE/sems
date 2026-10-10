<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Filament\Support\EntryFormData;
use App\Features\Verification\Tests\Support\Problems;
use Tests\Support\Thrown;

it('turns entries into form rows and back without loss', function (): void {
    $entries = [
        new ResultEntryData(11, EntryStatus::Competing, 1, 78500),
        new ResultEntryData(12, EntryStatus::Competing, 2, null),
        new ResultEntryData(13, EntryStatus::Forfeit, null, null),
    ];

    $rows = EntryFormData::rows($entries);

    expect($rows[0])->toBe(['event_entry_id' => 11, 'status' => 'competing', 'rank' => 1, 'raw_score' => '78.500']);
    expect($rows[2])->toBe(['event_entry_id' => 13, 'status' => 'forfeit', 'rank' => null, 'raw_score' => null]);
    expect(EntryFormData::entries($rows))->toEqual($entries);
});

it('reads form values typed by a person', function (): void {
    $entries = EntryFormData::entries([
        ['event_entry_id' => '4', 'status' => 'competing', 'rank' => '2', 'raw_score' => '9.5'],
        ['event_entry_id' => 5, 'status' => 'disqualified', 'rank' => '', 'raw_score' => ''],
        ['event_entry_id' => 6, 'status' => 'no_show', 'rank' => null, 'raw_score' => 12],
    ]);

    expect($entries[0])->toEqual(new ResultEntryData(4, EntryStatus::Competing, 2, 9500));
    expect($entries[1])->toEqual(new ResultEntryData(5, EntryStatus::Disqualified, null, null));
    expect($entries[2])->toEqual(new ResultEntryData(6, EntryStatus::NoShow, null, 12000));
});

it('refuses a row it cannot understand', function (mixed $rows): void {
    $exception = Thrown::by(fn (): array => EntryFormData::entries($rows), InvalidDecisionException::class);

    expect(array_keys(Problems::errors($exception)))->toBe(['entries']);
})->with([
    'a row that is not a list' => [['nonsense']],
    'a missing entry id' => [[['status' => 'competing', 'rank' => 1]]],
    'a text entry id' => [[['event_entry_id' => 'abc', 'status' => 'competing', 'rank' => 1]]],
    'an unknown status' => [[['event_entry_id' => 1, 'status' => 'winner', 'rank' => 1]]],
    'a missing status' => [[['event_entry_id' => 1, 'rank' => 1]]],
    'a raw score with too many decimals' => [[['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'raw_score' => '1.2345']]],
    'a raw score with letters' => [[['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'raw_score' => '12a']]],
]);

it('reads nothing as no entries', function (): void {
    expect(EntryFormData::entries(null))->toBe([]);
    expect(EntryFormData::entries('text'))->toBe([]);
    expect(EntryFormData::entries([]))->toBe([]);
});

it('offers every entry status with its label', function (): void {
    expect(EntryFormData::statusOptions())->toBe([
        'competing' => 'Competing',
        'forfeit' => 'Forfeit',
        'disqualified' => 'Disqualified',
        'no_show' => 'No show',
    ]);
});
