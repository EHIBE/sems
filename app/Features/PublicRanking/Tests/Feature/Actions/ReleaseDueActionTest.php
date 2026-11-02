<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\ReleaseDueAction;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FailingAuditRecorder;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('publishes a due final ranking, recomputes the released standings and writes the snapshot', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Event::fake([ReleaseCompleted::class]);
    $world = PublicRankingWorld::activeReal();
    $versionId = $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Released);
    expect($result->editionId)->toBe($world->editionId);
    expect($result->version)->toBe(1);
    expect($result->versionsReleased)->toBe(1);

    $published = resolve(ResultVersions::class)->find($versionId)?->publishedAt;
    expect($published?->toIso8601String())->toBe('2026-12-14T08:00:00+00:00');

    $payload = Releases::latestPayload();
    $document = Releases::fileDocument($path);

    expect($payload['version'])->toBe(1);
    expect($payload['final'])->toBeFalse();
    expect($payload['generated_at'])->toBe('2026-12-14T16:00:00+08:00');
    expect(data_get($payload, 'standings.*.department.code'))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);
    expect(data_get($payload, 'standings.*.rank'))->toBe([1, 2, 3, 4, 5]);
    expect(data_get($payload, 'standings.*.points'))->toEqual([10.0, 8.0, 6.0, 4.0, 2.0]);
    expect(data_get($payload, 'recent.0.event'))->toBe('Basketball');
    expect(data_get($payload, 'recent.0.released_at'))->toBe('2026-12-14T16:00:00+08:00');
    expect($document)->toEqual($payload);

    Event::assertDispatchedTimes(ReleaseCompleted::class, 1);
    Event::assertDispatched(
        ReleaseCompleted::class,
        static fn (ReleaseCompleted $event): bool => $event->editionId === $world->editionId && $event->version === 1 && $event->versionsReleased === 1,
    );
});

it('publishes the overall score of a percentage-based edition next to the points', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->scoreByPercentage();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Releases::run();

    $payload = Releases::latestPayload();

    expect($payload['scoring_method'] ?? null)->toBe('percentage');
    expect(data_get($payload, 'standings.*.score_percent'))->toEqual([100.0, 80.0, 60.0, 40.0, 20.0]);
    expect(data_get($payload, 'standings.*.points'))->toEqual([10.0, 8.0, 6.0, 4.0, 2.0]);
    expect(PayloadKeys::violations($payload))->toBe([]);
});

it('records one audit row for the run next to the publication and the recomputation', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Releases::run();

    $runs = AuditRows::all('release.run');

    expect($runs)->toHaveCount(1);
    expect($runs[0]['actor_type'])->toBe('system');
    expect($runs[0]['subject_type'])->toBe('release');
    expect($runs[0]['edition_id'])->toBe($world->editionId);
    expect($runs[0]['before'])->toBeNull();
    expect(data_get($runs[0], 'after.version'))->toBe(1);
    expect(data_get($runs[0], 'after.versions_released'))->toBe(1);
    expect(data_get($runs[0], 'after.departments'))->toBe(5);
    expect(data_get($runs[0], 'after.events_listed'))->toBe(1);
    expect(data_get($runs[0], 'after.final'))->toBeFalse();
    expect(AuditRows::all('result.published'))->toHaveCount(1);
    expect(AuditRows::all('standings.recomputed'))->toHaveCount(1);
});

it('never releases a result early and releases it on time', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $versionId = $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:00:01'));

    $early = Releases::run();

    expect($early->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(0);
    expect(file_exists($path))->toBeFalse();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->toBeNull();

    $clock->advanceSeconds(1);

    $onTime = Releases::run();

    expect($onTime->outcome)->toBe(ReleaseOutcome::Released);
    expect(file_exists($path))->toBeTrue();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->not->toBeNull();
});

it('leaves a result that is not approved out of the release', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $versionId = $world->submit($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);

    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Idle);
    expect(file_exists($path))->toBeFalse();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->toBeNull();
});

it('does nothing for a rehearsal edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeRehearsal();
    $versionId = $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    Event::fake([ReleaseCompleted::class]);

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(0);
    expect(file_exists($path))->toBeFalse();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->toBeNull();
    expect(AuditRows::all('release.run'))->toBe([]);
    Event::assertNotDispatched(ReleaseCompleted::class);
});

it('keeps the results of a rehearsal edition away from the release of the active real edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $real = PublicRankingWorld::activeReal();
    $real->approve($real->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));

    $rehearsal = $real->alongside(EditionFactory::new()->rehearsal()->active()->createOne()->id);
    $rehearsalVersion = $rehearsal->approve($rehearsal->event('Rehearsal Chess'), ['CHS', 'SHS', 'CEAS', 'CEAT', 'BC'], FixtureStandings::at('2026-12-14 07:00:00'));

    $result = Releases::run();

    $payload = Releases::latestPayload();

    expect($result->versionsReleased)->toBe(1);
    expect(data_get($payload, 'recent.*.event'))->toBe(['Basketball']);
    expect(data_get($payload, 'standings.0.department.code'))->toBe('BC');
    expect(resolve(ResultVersions::class)->find($rehearsalVersion)?->publishedAt)->toBeNull();
    expect(file_exists($path))->toBeTrue();
});

it('does nothing for a closed real edition that was never released and for a draft one', function (string $kind): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = $kind === 'closed' ? PublicRankingWorld::closedReal() : PublicRankingWorld::draftReal();
    $versionId = $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(0);
    expect(file_exists($path))->toBeFalse();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->toBeNull();
})->with(['closed', 'draft']);

it('does nothing when nothing is due and the file is current', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $before = file_get_contents($path);
    $audit = count(AuditRows::all());
    Event::fake([ReleaseCompleted::class]);

    $again = Releases::run();

    expect($again->outcome)->toBe(ReleaseOutcome::Idle);
    expect(Releases::snapshotCount())->toBe(1);
    expect(file_get_contents($path))->toBe($before);
    expect(count(AuditRows::all()))->toBe($audit);
    Event::assertNotDispatched(ReleaseCompleted::class);
});

it('counts versions up with every release and lists the newest ranking first', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world, 'Basketball');

    $clock->advanceSeconds(3600);
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:30:00'));

    $second = Releases::run();
    $payload = Releases::latestPayload();

    expect($second->outcome)->toBe(ReleaseOutcome::Released);
    expect($second->version)->toBe(2);
    expect(Releases::snapshotCount())->toBe(2);
    expect($payload['version'])->toBe(2);
    expect(data_get($payload, 'recent.*.event'))->toBe(['Chess', 'Basketball']);
    expect(data_get($payload, 'standings.*.points'))->toEqual([18.0, 18.0, 12.0, 8.0, 4.0]);
    expect(Releases::fileDocument($path)['version'])->toBe(2);
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('releases several due rankings in one version', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $order = ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'];
    $world->approve($world->event('Basketball'), $order, FixtureStandings::at('2026-12-14 07:00:00'));
    $world->approve($world->event('Volleyball'), $order, FixtureStandings::at('2026-12-14 07:30:00'));
    $world->approve($world->event('Chess'), $order, FixtureStandings::at('2026-12-14 07:45:00'));

    $result = Releases::run();

    expect($result->versionsReleased)->toBe(3);
    expect($result->version)->toBe(1);
    expect(Releases::snapshotCount())->toBe(1);
    expect(data_get(Releases::latestPayload(), 'standings.0.points'))->toEqual(30.0);
});

it('shows a correction as corrected with the previous ranks, and only after the correction is released', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $basketball = $world->event('Basketball');
    $world->approve($basketball, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    Releases::run();

    $clock->advanceSeconds(3600);
    $world->approve($basketball, ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 11:00:00'), number: 2, corrected: true);

    $held = Releases::run();

    expect($held->outcome)->toBe(ReleaseOutcome::Idle);
    expect(data_get(Releases::fileDocument($path), 'standings.0.department.code'))->toBe('BC');
    expect(data_get(Releases::fileDocument($path), 'recent.0.corrected'))->toBeFalse();

    $clock->advanceSeconds(7200);

    $released = Releases::run();
    $document = Releases::fileDocument($path);

    expect($released->outcome)->toBe(ReleaseOutcome::Released);
    expect($released->version)->toBe(2);
    expect(data_get($document, 'standings.0.department.code'))->toBe('CEAT');
    expect(data_get($document, 'standings.0.points'))->toEqual(10.0);
    expect(data_get($document, 'standings.1.points'))->toEqual(8.0);
    expect(data_get($document, 'recent.0.corrected'))->toBeTrue();
    expect(data_get($document, 'recent.0.ranks.0.code'))->toBe('CEAT');
    expect(data_get($document, 'recent.0.previous_ranks'))->toBe([
        ['rank' => 1, 'code' => 'BC'],
        ['rank' => 2, 'code' => 'CEAT'],
        ['rank' => 3, 'code' => 'CEAS'],
        ['rank' => 4, 'code' => 'SHS'],
        ['rank' => 5, 'code' => 'CHS'],
    ]);
    expect(data_get($document, 'recent'))->toHaveCount(1);
});

it('drops the previous ranks of a correction once the note window has passed but keeps the tag', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $basketball = $world->event('Basketball');
    $world->approve($basketball, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    Releases::run();
    $world->approve($basketball, ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:00:00'), number: 2, corrected: true);
    Releases::run();

    $clock->advanceSeconds(25 * 3600);
    $world->approve($world->event('Chess'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-15 08:00:00'));
    Releases::run();

    $document = Releases::fileDocument($path);

    expect(data_get($document, 'recent.*.event'))->toBe(['Chess', 'Basketball']);
    expect(data_get($document, 'recent.1.corrected'))->toBeTrue();
    expect(data_get($document, 'recent.1.previous_ranks'))->toBe([]);
});

it('marks a tie and explains it', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->rankByTotalPointsOnly();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));

    Releases::run();

    $document = Releases::fileDocument($path);

    expect(data_get($document, 'standings.*.tied'))->toBe([true, true, false, false, false]);
    expect(data_get($document, 'standings.*.rank'))->toBe([1, 1, 3, 4, 5]);
    expect(data_get($document, 'notes'))->toBe(['BC and CEAT are tied on points and every tie-break rule. COA will decide.']);
});

it('carries no key outside the public allow list', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->rankByTotalPointsOnly();

    $basketball = $world->event('Basketball');
    $world->approve($basketball, ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    Releases::run();
    $world->approve($basketball, ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:00:00'), number: 2, corrected: true);
    Releases::run();

    expect(PayloadKeys::violations(Releases::fileDocument($path)))->toBe([]);
    expect(PayloadKeys::violations(Releases::latestPayload()))->toBe([]);
});

it('keeps the database and the previous file when the release fails half way', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $before = file_get_contents($path);
    $second = $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:30:00'));
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    Thrown::by(static fn (): mixed => Releases::run(), RuntimeException::class);

    expect(Releases::snapshotCount())->toBe(1);
    expect(file_get_contents($path))->toBe($before);
    expect(resolve(ResultVersions::class)->find($second)?->publishedAt)->toBeNull();
});

it('keeps the committed snapshot and the old file when the file cannot be replaced, then repairs it on the next run', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $before = file_get_contents($path);
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:30:00'));
    $clock->advanceSeconds(60);
    Releases::failingFile();
    Event::fake([ReleaseCompleted::class]);

    Thrown::by(static fn (): mixed => Releases::run(), SnapshotWriteException::class);

    expect(Releases::snapshotCount())->toBe(2);
    expect(file_get_contents($path))->toBe($before);
    expect(SnapshotPath::leftovers($path))->toBe([]);
    Event::assertNotDispatched(ReleaseCompleted::class);

    Releases::workingFile();
    $repaired = Releases::run();

    expect($repaired->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect($repaired->version)->toBe(2);
    expect(Releases::fileDocument($path)['version'])->toBe(2);
    expect(data_get(Releases::fileDocument($path), 'recent.*.event'))->toBe(['Chess', 'Basketball']);
    expect(Releases::snapshotCount())->toBe(2);
    Event::assertNotDispatched(ReleaseCompleted::class);
    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Idle);
});

it('does not announce a release when the file is only written again', function (string $damage): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Event::fake([ReleaseCompleted::class]);

    if ($damage === 'removed') {
        unlink($path);
    } else {
        file_put_contents($path, '{"version":');
    }

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect($result->versionsReleased)->toBe(0);
    expect(Releases::fileDocument($path)['version'])->toBe(1);
    Event::assertNotDispatched(ReleaseCompleted::class);
})->with(['removed', 'damaged']);

it('removes the file of the earlier edition when a new edition is active and has no snapshot yet', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $earlier = PublicRankingWorld::activeReal();
    Releases::afterReleasing($earlier);
    Releases::close($earlier->editionId);
    Releases::run();
    EditionFactory::new()->real()->active()->createOne(['year' => 2027]);
    Event::fake([ReleaseCompleted::class]);

    expect(Releases::fileDocument($path)['final'])->toBeTrue();

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Cleared);
    expect($result->editionId)->toBeNull();
    expect($result->versionsReleased)->toBe(0);
    expect(file_exists($path))->toBeFalse();
    expect(SnapshotPath::leftovers($path))->toBe([]);
    expect(Releases::snapshotCount())->toBe(2);
    Event::assertNotDispatched(ReleaseCompleted::class);

    $runs = AuditRows::all('release.run');

    expect($runs)->toHaveCount(3);
    expect($runs[2]['reason'])->toBe('snapshot_file_removed');
    expect($runs[2]['edition_id'])->toBeNull();
    expect(CanonicalJson::of($runs[2]['before']))->toBe(CanonicalJson::of(['edition_id' => $earlier->editionId, 'version' => 2]));
    expect($runs[2]['after'])->toBeNull();
    expect($runs[2]['actor_type'])->toBe('system');
});

it('has nothing left to remove on the next run', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $earlier = PublicRankingWorld::activeReal();
    Releases::afterReleasing($earlier);
    Releases::close($earlier->editionId);
    Releases::run();
    EditionFactory::new()->real()->active()->createOne(['year' => 2027]);
    Releases::run();
    $audit = count(AuditRows::all());

    $again = Releases::run();

    expect($again->outcome)->toBe(ReleaseOutcome::Idle);
    expect(file_exists($path))->toBeFalse();
    expect(count(AuditRows::all()))->toBe($audit);
});

it('releases the first result of the new edition after the file of the earlier edition was removed', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $earlier = PublicRankingWorld::activeReal();
    Releases::afterReleasing($earlier);
    Releases::close($earlier->editionId);
    Releases::run();
    $newEdition = EditionFactory::new()->real()->active()->createOne(['year' => 2027]);
    Releases::run();
    $current = $earlier->alongside($newEdition->id);
    $current->approve($current->event('Basketball'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:30:00'));

    $clock->advanceSeconds(3600);

    $result = Releases::run();
    $document = Releases::fileDocument($path);

    expect($result->outcome)->toBe(ReleaseOutcome::Released);
    expect($result->editionId)->toBe($newEdition->id);
    expect($result->version)->toBe(1);
    expect(data_get($document, 'edition.id'))->toBe($newEdition->id);
    expect($document['final'])->toBeFalse();
    expect(data_get($document, 'standings.0.department.code'))->toBe('CEAT');
});

it('replaces the file of the earlier edition when the new edition releases before it was removed', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $earlier = PublicRankingWorld::activeReal();
    Releases::afterReleasing($earlier);
    Releases::close($earlier->editionId);
    Releases::run();
    $newEdition = EditionFactory::new()->real()->active()->createOne(['year' => 2027]);
    $current = $earlier->alongside($newEdition->id);
    $current->approve($current->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:30:00'));

    $clock->advanceSeconds(3600);

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Released);
    expect(data_get(Releases::fileDocument($path), 'edition.id'))->toBe($newEdition->id);
    expect(data_get(Releases::fileDocument($path), 'version'))->toBe(1);
    expect(SnapshotPath::leftovers($path))->toBe([]);
});

it('removes a damaged file when no snapshot belongs to the current edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeReal();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"version":');

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Cleared);
    expect(file_exists($path))->toBeFalse();
});

it('removes a stray file when no edition has a snapshot at all', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"edition":{"id":9,"name":"NDDU","year":2025},"version":4,"generated_at":"2025-12-14T16:05:00+08:00"}');

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Cleared);
    expect(file_exists($path))->toBeFalse();
    expect(Releases::snapshotCount())->toBe(0);
});

it('removes the file left by an earlier edition while only a rehearsal is active', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeRehearsal();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"edition":{"id":9,"name":"NDDU","year":2025},"version":4,"generated_at":"2025-12-14T16:05:00+08:00"}');

    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Cleared);
    expect(file_exists($path))->toBeFalse();
});

it('writes the file again when it holds another edition with the same version and time', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $earlier = EditionFactory::new()->real()->closed()->createOne(['year' => 2025]);
    $edition = EditionFactory::new()->real()->active()->createOne(['year' => 2026]);
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, json_encode([
        'edition' => ['id' => $earlier->id, 'name' => 'NDDU Intramurals 2025', 'year' => 2025],
        'generated_at' => '2026-12-14T16:05:00+08:00',
        'version' => 1,
        'final' => true,
    ], JSON_THROW_ON_ERROR));

    $result = Releases::run();
    $document = Releases::fileDocument($path);

    expect($result->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect($result->editionId)->toBe($edition->id);
    expect(data_get($document, 'edition.id'))->toBe($edition->id);
    expect($document['final'])->toBeFalse();
    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Idle);
});

it('writes the file again when it carries no edition at all', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $edition = EditionFactory::new()->real()->active()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"version":1,"generated_at":"2026-12-14T16:05:00+08:00"}');

    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect(data_get(Releases::fileDocument($path), 'edition.id'))->toBe($edition->id);
});

it('keeps the file and fails the run when it cannot be removed, and removes it once it can', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeReal();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"edition":{"id":9,"name":"NDDU","year":2025},"version":4,"generated_at":"2025-12-14T16:05:00+08:00"}');
    Releases::undeletableFile();

    Thrown::by(static fn (): mixed => Releases::run(), SnapshotWriteException::class);

    expect(file_exists($path))->toBeTrue();
    expect(AuditRows::all('release.run'))->toBe([]);

    Releases::workingFile();

    expect(Releases::run()->outcome)->toBe(ReleaseOutcome::Cleared);
    expect(file_exists($path))->toBeFalse();
});

it('writes the file again when it was removed or holds another version', function (string $damage): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);

    if ($damage === 'removed') {
        unlink($path);
    } else {
        file_put_contents($path, '{"version":99,"generated_at":"2020-01-01T00:00:00+08:00"}');
    }

    $result = Releases::run();

    expect($result->outcome)->toBe(ReleaseOutcome::Rewritten);
    expect(Releases::fileDocument($path)['version'])->toBe(1);
    expect(Releases::snapshotCount())->toBe(1);
    expect(AuditRows::all('release.run'))->toHaveCount(2);
})->with(['removed', 'another version']);

it('refuses everyone but the system and records the denied attempt', function (string $who): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $versionId = $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:00:00'));
    $actor = $who === 'judge' ? new ActorData(ActorKind::Judge, 9, null, 'Judge') : Releases::staff($who);

    Thrown::by(static fn (): mixed => resolve(ReleaseDueAction::class)->execute($actor), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['subject_type'])->toBe('release');
    expect($denied[0]['reason'])->toBe('publicranking.release');
    expect(Releases::snapshotCount())->toBe(0);
    expect(file_exists($path))->toBeFalse();
    expect(resolve(ResultVersions::class)->find($versionId)?->publishedAt)->toBeNull();
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff', 'volunteer', 'judge']);
