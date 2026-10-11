<?php

declare(strict_types=1);

use App\Features\Scoring\Actions\PurgeRoundPointersAction;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

it('clears the official version of every round of the edition and keeps the rounds', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    ScoringWorld::event($catalog, 8, editionId: 3);
    $first = Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion(ScoringWorld::resultVersion(7, null, 1))->createOne();
    $second = Round::factory()->forEvent(8)->inSequence(1)->withOfficialVersion(ScoringWorld::resultVersion(8, null, 1))->createOne();
    $unpointed = Round::factory()->forEvent(8)->inSequence(2)->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);

    assertDatabaseCount('rounds', 3);
    assertDatabaseHas('rounds', ['id' => $first->id, 'official_version_id' => null]);
    assertDatabaseHas('rounds', ['id' => $second->id, 'official_version_id' => null]);
    assertDatabaseHas('rounds', ['id' => $unpointed->id, 'official_version_id' => null]);
});

it('also clears the rounds of soft-deleted events of the edition', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    ScoringWorld::event($catalog, 8, editionId: 3, isTrashed: true);
    $liveVersion = ScoringWorld::resultVersion(7, null, 1);
    $trashedVersion = ScoringWorld::resultVersion(8, null, 1);
    $live = Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion($liveVersion)->createOne();
    $trashed = Round::factory()->forEvent(8)->inSequence(1)->withOfficialVersion($trashedVersion)->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);

    assertDatabaseHas('rounds', ['id' => $live->id, 'official_version_id' => null]);
    assertDatabaseHas('rounds', ['id' => $trashed->id, 'official_version_id' => null]);
    expect(DB::table('events')->where('id', 8)->value('deleted_at'))->toBeString();
});

it('leaves the rounds of soft-deleted events of other editions alone', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    ScoringWorld::event($catalog, 8, editionId: 4, isTrashed: true);
    $versionId = ScoringWorld::resultVersion(8, null, 1);
    $other = Round::factory()->forEvent(8)->inSequence(1)->withOfficialVersion($versionId)->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);

    assertDatabaseHas('rounds', ['id' => $other->id, 'official_version_id' => $versionId]);
});

it('leaves the rounds of other editions alone', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    ScoringWorld::event($catalog, 8, editionId: 4);
    $versionId = ScoringWorld::resultVersion(8, null, 1);
    Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion(ScoringWorld::resultVersion(7, null, 1))->createOne();
    $other = Round::factory()->forEvent(8)->inSequence(1)->withOfficialVersion($versionId)->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);

    assertDatabaseHas('rounds', ['id' => $other->id, 'official_version_id' => $versionId]);
});

it('does nothing for an edition without events', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    $versionId = ScoringWorld::resultVersion(7, null, 1);
    $round = Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion($versionId)->createOne();

    app(PurgeRoundPointersAction::class)->execute(99);

    assertDatabaseHas('rounds', ['id' => $round->id, 'official_version_id' => $versionId]);
});

it('lets the result versions be deleted afterwards because nothing points at them', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    $versionId = ScoringWorld::resultVersion(7, null, 1);
    Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion($versionId)->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);
    DB::table('result_versions')->where('id', $versionId)->delete();

    assertDatabaseCount('result_versions', 0);
});

it('writes no audit row of its own', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, editionId: 3);
    Round::factory()->forEvent(7)->inSequence(1)->withOfficialVersion(ScoringWorld::resultVersion(7, null, 1))->createOne();

    app(PurgeRoundPointersAction::class)->execute(3);

    expect(AuditLogReader::all())->toBe([]);
});
