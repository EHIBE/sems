<?php

declare(strict_types=1);

use App\Features\PublicRanking\Tests\Support\Artisans;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Illuminate\Support\Facades\Artisan;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('says there is nothing to release and succeeds', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeReal();

    Artisans::run('uss:release-due')
        ->expectsOutputToContain('Nothing to release.')
        ->assertExitCode(0);

    expect(file_exists($path))->toBeFalse();
});

it('releases what is due and writes the snapshot', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Artisans::run('uss:release-due')
        ->expectsOutputToContain('Released 1 result(s) as snapshot version 1.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['version'])->toBe(1);
});

it('does the same on the second run without releasing again', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));

    Artisans::run('uss:release-due')->assertExitCode(0);

    Artisans::run('uss:release-due')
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

    Artisans::run('uss:release-due')
        ->expectsOutputToContain('The snapshot file could not be written')
        ->assertExitCode(1);

    expect(file_exists($path))->toBeFalse();
    expect(Releases::snapshotCount())->toBe(1);

    Releases::workingFile();

    Artisans::run('uss:release-due')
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

    Artisans::run('uss:release-due')
        ->expectsOutputToContain('Marked snapshot version 2 as final.')
        ->assertExitCode(0);

    expect(Releases::fileDocument($path)['final'])->toBeTrue();
});

it('is registered with the console kernel', function (): void {
    expect(array_key_exists('uss:release-due', Artisan::all()))->toBeTrue();
});
