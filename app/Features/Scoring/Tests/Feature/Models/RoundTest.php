<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('mass assigns only the documented columns and never the official version', function (): void {
    expect(fn (): Round => new Round(['id' => 99]))->toThrow(MassAssignmentException::class)
        ->and(fn (): Round => new Round(['official_version_id' => 5]))->toThrow(MassAssignmentException::class);

    $round = new Round(['event_id' => 3, 'name' => 'Final', 'sequence' => 2, 'kind' => RoundKind::Judged, 'entry_order' => [4, 5]]);

    expect($round->name)->toBe('Final')
        ->and($round->kind)->toBe(RoundKind::Judged)
        ->and($round->entryOrder())->toBe([4, 5]);
});

it('builds the round data object from the stored columns', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $versionId = ScoringWorld::resultVersion(7);
    $round = Round::factory()->forEvent(7)->inSequence(2)->judged()->withEntryOrder(12, 10, 11)->withOfficialVersion($versionId)->createOne(['name' => 'Semifinal']);

    $data = Round::query()->findOrFail($round->id)->toData();

    expect($data->id)->toBe($round->id)
        ->and($data->eventId)->toBe(7)
        ->and($data->name)->toBe('Semifinal')
        ->and($data->sequence)->toBe(2)
        ->and($data->kind)->toBe(RoundKind::Judged)
        ->and($data->officialVersionId)->toBe($versionId)
        ->and($data->entryOrder)->toBe([12, 10, 11]);
});

it('stores a round without an entry order as an empty list and without an official version', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    $data = Round::query()->findOrFail($round->id)->toData();

    expect($data->entryOrder)->toBe([])
        ->and($data->officialVersionId)->toBeNull()
        ->and($data->kind)->toBe(RoundKind::Informational);
});

it('keeps only whole numbers of a stored entry order', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    DB::table('rounds')->where('id', $round->id)->update(['entry_order' => '[3,"x",null,4.5,5]']);

    expect(Round::query()->findOrFail($round->id)->entryOrder())->toBe([3, 5]);
});

it('rejects a second round with the same sequence in the same event', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    Round::factory()->forEvent(7)->inSequence(1)->createOne();

    expect(fn (): Round => Round::factory()->forEvent(7)->inSequence(1)->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('lets different events reuse the same sequence', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);

    Round::factory()->forEvent(7)->inSequence(1)->createOne();
    Round::factory()->forEvent(8)->inSequence(1)->createOne();

    expect(Round::query()->where('sequence', 1)->count())->toBe(2);
});

it('refuses a round for an event that does not exist', function (): void {
    expect(fn (): Round => Round::factory()->forEvent(404)->createOne())->toThrow(QueryException::class);
});

it('lists the audited values of a round with the kind as text and the entry order as a list', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(3)->judged()->withEntryOrder(2, 1)->createOne(['name' => 'Final']);

    expect($round->auditValues())->toBe([
        'event_id' => 7,
        'name' => 'Final',
        'sequence' => 3,
        'kind' => 'judged',
        'entry_order' => [2, 1],
        'format' => 'ranked',
        'weight' => null,
        'venue_id' => null,
        'starts_at' => null,
        'ends_at' => null,
        'day_number' => null,
    ]);
});
