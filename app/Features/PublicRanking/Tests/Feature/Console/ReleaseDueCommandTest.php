<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Tests\Support\Artisans;
use App\Features\PublicRanking\Tests\Support\FailingAuditRecorder;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Shared\Audit\AuditRecorder;
use Database\Factories\EditionFactory;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('says there is nothing to release and succeeds', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeReal();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Nothing to release.')
        ->assertExitCode(0);

    expect(file_exists($path))->toBeFalse();
});

it('releases what is due and writes the snapshot', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Released 1 result(s) as snapshot version 1.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['version'])->toBe(1);
});

it('does the same on the second run without releasing again', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Artisans::run('sems:release-due')->assertExitCode(0);

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Nothing to release.')
        ->assertExitCode(0);

    expect(Releases::snapshotCount())->toBe(1);
});

it('fails with a message when the snapshot file cannot be written and repairs it next time', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));
    Releases::failingFile();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('The snapshot file could not be written')
        ->assertExitCode(1);

    expect(file_exists($path))->toBeFalse();
    expect(Releases::snapshotCount())->toBe(1);

    Releases::workingFile();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Rewrote the snapshot file for version 1.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['version'])->toBe(1);
});

it('marks the snapshot as final after the edition closed', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Marked snapshot version 2 as final.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['final'])->toBeTrue();
});

it('is registered with the console kernel', function (): void {
    expect(array_key_exists('sems:release-due', Artisan::all()))->toBeTrue();
});

it('removes the file of an earlier edition and says so when a new edition has nothing released yet', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $earlier = PublicRankingWorld::activeReal();
    Releases::afterReleasing($earlier);
    Releases::close($earlier->editionId);
    Releases::run();
    EditionFactory::new()->real()->active()->createOne(['year' => 2027]);

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Removed the snapshot file because no snapshot belongs to the current edition.')
        ->assertExitCode(0);

    expect(file_exists($path))->toBeFalse();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Nothing to release.')
        ->assertExitCode(0);
});

it('fails with a message when the file of an earlier edition cannot be removed', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeReal();
    mkdir(dirname($path), 0755, true);
    file_put_contents($path, '{"edition":{"id":9,"name":"NDDU","year":2025},"version":4,"generated_at":"2025-12-14T16:05:00+08:00"}');
    Releases::undeletableFile();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('could not be removed')
        ->assertExitCode(1);

    expect(file_exists($path))->toBeTrue();
});

it('reveals the hidden standings once their reveal time has passed, before releasing', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    resolve(HideStandingsAction::class)->execute(
        Releases::staff('organizer'),
        new CurtainData(CurtainMode::Curtain, 'Results at the closing programme', null, FixtureStandings::at('2026-12-14 08:30:00')),
    );

    Artisans::run('sems:release-due')
        ->doesntExpectOutputToContain('Revealed the hidden public standings')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['standings'])->toBe([]);

    $clock->advanceSeconds(1800);

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('Revealed the hidden public standings at their scheduled time.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path))->not->toHaveKey('curtain')
        ->and(Releases::fileDocument($path)['standings'])->toHaveCount(5);
});

it('reports a failed scheduled reveal and still runs the release', function (): void {
    SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    resolve(HideStandingsAction::class)->execute(
        Releases::staff('organizer'),
        new CurtainData(CurtainMode::Curtain, 'Results at the closing programme', null, FixtureStandings::at('2026-12-14 08:30:00')),
    );
    $clock->advanceSeconds(3600);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);
    Exceptions::fake();

    Artisans::run('sems:release-due')
        ->expectsOutputToContain('The scheduled reveal failed and runs again next minute')
        ->expectsOutputToContain('Nothing to release.')
        ->assertExitCode(0);

    Exceptions::assertReported(RuntimeException::class);
    expect(StandingsCurtain::query()->count())->toBe(1);
});
