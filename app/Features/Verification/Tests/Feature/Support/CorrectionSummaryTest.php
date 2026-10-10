<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Verification\Support\CorrectionSummary;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Database\Factories\DepartmentFactory;
use Database\Factories\EventEntryFactory;

/**
 * @return array<int, ResultEntryData>
 */
function verificationRanked(int ...$entryIds): array
{
    return VerificationWorld::ranking(...$entryIds);
}

it('lists a swap of two ranks as one line per entry', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;

    $lines = resolve(CorrectionSummary::class)->lines($event->eventId, verificationRanked($bc, $ceat, $ceas), verificationRanked($ceat, $bc, $ceas));

    expect($lines)->toBe(['BC: rank 1 -> 2', 'CEAT: rank 2 -> 1']);
});

it('says nothing about entries that did not change', function (): void {
    $event = VerificationWorld::event();

    expect(resolve(CorrectionSummary::class)->lines($event->eventId, verificationRanked(...$event->entryIds), verificationRanked(...$event->entryIds)))->toBe([]);
});

it('describes every kind of status change', function (EntryStatus $status, string $line): void {
    $event = VerificationWorld::event();
    [$bc, $ceat, $ceas] = $event->entryIds;
    $after = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, $status, null, null),
        new ResultEntryData($ceas, EntryStatus::Competing, 2, null),
    ];

    $lines = resolve(CorrectionSummary::class)->lines($event->eventId, verificationRanked($bc, $ceat, $ceas), $after);

    expect($lines)->toBe(['CEAT: '.$line, 'CEAS: rank 3 -> 2']);
})->with([
    'forfeit' => [EntryStatus::Forfeit, 'marked forfeit'],
    'disqualified' => [EntryStatus::Disqualified, 'marked disqualified'],
    'no show' => [EntryStatus::NoShow, 'marked no show'],
]);

it('describes an entry that competes again', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat] = $event->entryIds;
    $before = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Forfeit, null, null),
    ];
    $after = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData($ceat, EntryStatus::Competing, 2, null),
    ];

    expect(resolve(CorrectionSummary::class)->lines($event->eventId, $before, $after))->toBe(['CEAT: competing again at rank 2']);
});

it('describes a score change in three decimals and a combined change on one line', function (): void {
    $event = VerificationWorld::event();
    [$bc, $ceat] = $event->entryIds;
    $before = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, 78000),
        new ResultEntryData($ceat, EntryStatus::Competing, 2, null),
    ];
    $after = [
        new ResultEntryData($bc, EntryStatus::Competing, 1, 80500),
        new ResultEntryData($ceat, EntryStatus::Competing, 3, 1),
    ];

    expect(resolve(CorrectionSummary::class)->lines($event->eventId, $before, $after))
        ->toBe(['BC: score 78.000 -> 80.500', 'CEAT: rank 2 -> 3, score - -> 0.001']);
});

it('names the entry of a department with its label when the department has more than one', function (): void {
    $event = VerificationWorld::event(entries: 1);
    $departmentId = DepartmentFactory::new()->createOne(['code' => 'BCX', 'team_name' => 'BCX team'])->id;
    $second = EventEntryFactory::new()->forEvent($event->eventId)->forDepartment($departmentId)->labelled('Team B')->createOne()->id;
    [$first] = $event->entryIds;

    $lines = resolve(CorrectionSummary::class)->lines($event->eventId, verificationRanked($first, $second), verificationRanked($second, $first));

    expect($lines)->toBe(['BC: rank 1 -> 2', 'BCX (Team B): rank 2 -> 1']);
});

it('keeps ten lines whole, adds the count of the rest after them and never adds a line for none', function (int $changed, int $total, bool $trimmed): void {
    $event = VerificationWorld::event(entries: 14);
    $ids = $event->entryIds;
    $before = [];
    $after = [];

    foreach ($ids as $position => $entryId) {
        $before[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 1, null);
        $after[] = new ResultEntryData($entryId, EntryStatus::Competing, $position < $changed ? $position + 101 : $position + 1, null);
    }

    $lines = resolve(CorrectionSummary::class)->lines($event->eventId, $before, $after);

    expect(count($lines))->toBe($total);
    expect($lines[count($lines) - 1] === 'and '.($changed - 10).' more')->toBe($trimmed);
})->with([
    'one change' => [1, 1, false],
    'ten changes' => [10, 10, false],
    'eleven changes' => [11, 11, true],
    'fourteen changes' => [14, 11, true],
]);

it('shows the count of the rest in the last line', function (): void {
    $event = VerificationWorld::event(entries: 14);
    $before = [];
    $after = [];

    foreach ($event->entryIds as $position => $entryId) {
        $before[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 1, null);
        $after[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 101, null);
    }

    $lines = resolve(CorrectionSummary::class)->lines($event->eventId, $before, $after);

    expect($lines)->toHaveCount(11);
    expect($lines[0])->toBe('BC: rank 1 -> 101');
    expect($lines[10])->toBe('and 4 more');
});
