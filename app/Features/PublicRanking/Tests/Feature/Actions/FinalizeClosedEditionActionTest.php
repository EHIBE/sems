<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\FinalizeClosedEditionAction;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Shared\Authorization\ActorData;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('marks the last snapshot as final once the edition is closed, without releasing anything new', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $standings = data_get(Releases::latestPayload(), 'standings');
    $clock->advanceSeconds(3600);
    Releases::close($world->editionId);
    Event::fake([ReleaseCompleted::class]);

    $result = Releases::run();
    $payload = Releases::latestPayload();

    expect($result->outcome)->toBe(ReleaseOutcome::Finalized);
    expect($result->editionId)->toBe($world->editionId);
    expect($result->version)->toBe(2);
    expect($result->versionsReleased)->toBe(0);
    expect($payload['final'])->toBeTrue();
    expect($payload['version'])->toBe(2);
    expect($payload['generated_at'])->toBe('2026-12-14T17:00:00+08:00');
    expect(data_get($payload, 'standings'))->toEqual($standings);
    expect(Releases::fileDocument($path)['final'])->toBeTrue();
    expect(Releases::fileDocument($path)['version'])->toBe(2);
    Event::assertNotDispatched(ReleaseCompleted::class);

    $runs = AuditRows::all('release.run');

    expect($runs)->toHaveCount(2);
    expect($runs[1]['reason'])->toBe('edition_closed');
    expect(data_get($runs[1], 'after.final'))->toBeTrue();
    expect(data_get($runs[1], 'after.versions_released'))->toBe(0);
});

it('does not finalize twice and does not release a result that became due after the edition was closed', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();
    $late = $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:30:00'));
    $contents = file_get_contents($path);

    $again = Releases::run();

    expect($again->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(2);
    expect(file_get_contents($path))->toBe($contents);
    expect(resolve(ResultVersions::class)->find($late)?->publishedAt)->toBeNull();
});

it('repairs the file of a closed edition that is already final', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();
    unlink($path);

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect(Releases::fileDocument($path)['final'])->toBeTrue();
    expect(Releases::snapshotCount())->toBe(2);
});

it('leaves the snapshot of an edition that is still active alone', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $contents = file_get_contents($path);

    $result = resolve(FinalizeClosedEditionAction::class)->execute(ActorData::system());

    expect($result->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(1);
    expect(file_get_contents($path))->toBe($contents);
});

it('writes the final snapshot again when the file holds the document of another edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $earlier = EditionFactory::new()->real()->closed()->createOne(['year' => 2025]);
    $edition = EditionFactory::new()->real()->closed()->createOne(['year' => 2026]);
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(3, true)->createOne();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, json_encode([
        'edition' => ['id' => $earlier->id, 'name' => 'NDDU Intramurals 2025', 'year' => 2025],
        'generated_at' => '2026-12-14T16:05:00+08:00',
        'version' => 3,
        'final' => true,
    ], JSON_THROW_ON_ERROR));

    $result = resolve(FinalizeClosedEditionAction::class)->execute(ActorData::system());

    expect($result->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect($result->editionId)->toBe($edition->id);
    expect(data_get(Releases::fileDocument($path), 'edition.id'))->toBe($edition->id);
});

it('removes a stray file when no closed edition has a snapshot', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::closedReal();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"edition":{"id":9,"name":"NDDU","year":2025},"version":4,"generated_at":"2025-12-14T16:05:00+08:00"}');

    $result = resolve(FinalizeClosedEditionAction::class)->execute(ActorData::system());

    expect($result->outcome)->toBe(ReleaseOutcome::Cleared);
    expect(file_exists($path))->toBeFalse();
});

it('has nothing to finalize when a closed edition never released anything', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::closedReal();

    $result = resolve(FinalizeClosedEditionAction::class)->execute(ActorData::system());

    expect($result->outcome)->toBe(ReleaseOutcome::Idle);
    expect(file_exists($path))->toBeFalse();
});

it('never finalizes a snapshot of a rehearsal edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $edition = EditionFactory::new()->rehearsal()->closed()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();

    $result = resolve(FinalizeClosedEditionAction::class)->execute(ActorData::system());

    expect($result->outcome)->toBe(ReleaseOutcome::Idle);
    expect(PublishedSnapshot::query()->count())->toBe(1);
    expect(file_exists($path))->toBeFalse();
});

it('refuses everyone but the system', function (string $who): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    $actor = Releases::staff($who);

    Thrown::by(static fn (): mixed => resolve(FinalizeClosedEditionAction::class)->execute($actor), ForbiddenException::class);

    expect(Releases::snapshotCount())->toBe(1);
    expect(Releases::fileDocument($path)['final'])->toBeFalse();
    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
})->with(['jpg_admin', 'coa_member', 'volunteer']);
