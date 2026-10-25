<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\BoardStandingsController;
use App\Features\PublicRanking\Api\Controllers\PublicStandingsController;
use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Features\PublicRanking\Policies\PublishedSnapshotPolicy;
use App\Features\PublicRanking\Support\PublicSnapshotSettings;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('reads the snapshot settings from the configuration', function (): void {
    config([
        'sems.public_snapshot.path' => '/srv/board/standings.json',
        'sems.public_snapshot.recent_limit' => 12,
        'sems.public_snapshot.correction_note_hours' => 6,
        'sems.display_timezone' => 'Asia/Manila',
    ]);
    app()->forgetInstance(PublicSnapshotSettings::class);

    $settings = resolve(PublicSnapshotSettings::class);

    expect($settings->path)->toBe('/srv/board/standings.json');
    expect($settings->recentLimit)->toBe(12);
    expect($settings->correctionNoteHours)->toBe(6);
    expect($settings->timezone)->toBe('Asia/Manila');
});

it('falls back to the documented defaults when the configuration is unusable', function (): void {
    config([
        'sems.public_snapshot.path' => '',
        'sems.public_snapshot.recent_limit' => 0,
        'sems.public_snapshot.correction_note_hours' => 'many',
        'sems.display_timezone' => null,
    ]);
    app()->forgetInstance(PublicSnapshotSettings::class);

    $settings = resolve(PublicSnapshotSettings::class);

    expect($settings->path)->toBe(storage_path('app/board/standings.json'));
    expect($settings->recentLimit)->toBe(20);
    expect($settings->correctionNoteHours)->toBe(24);
    expect($settings->timezone)->toBe('Asia/Manila');
});

it('ships the configured defaults of the repository', function (): void {
    $settings = resolve(PublicSnapshotSettings::class);

    expect($settings->path)->toBe(storage_path('app/board/standings.json'));
    expect($settings->recentLimit)->toBe(20);
    expect($settings->correctionNoteHours)->toBe(24);
});

it('gives the snapshot file the configured path', function (): void {
    $path = SnapshotPath::fresh();
    $json = '{"version":1,"generated_at":"2026-12-14T16:05:00+08:00"}';

    resolve(SnapshotFile::class)->write(1, $json);

    expect(file_get_contents($path))->toBe($json);
});

it('registers the policy of the published snapshot', function (): void {
    expect(Gate::getPolicyFor(PublishedSnapshot::class))->toBeInstanceOf(PublishedSnapshotPolicy::class);
});

it('registers the public routes with their names', function (): void {
    expect(Route::has('home'))->toBeTrue();
    expect(Route::has('board.standings'))->toBeTrue();
    expect(Route::has('api.public.standings'))->toBeTrue();
    expect(Route::getRoutes()->getByName('board.standings')?->getActionName())->toBe(BoardStandingsController::class);
    expect(Route::getRoutes()->getByName('api.public.standings')?->getActionName())->toBe(PublicStandingsController::class);
});

it('throttles the api route with the read limiter and leaves the board route open for the proxy', function (): void {
    $api = Route::getRoutes()->getByName('api.public.standings');
    $board = Route::getRoutes()->getByName('board.standings');

    expect($api?->gatherMiddleware())->toContain('throttle:sems-api-read');
    expect($board?->gatherMiddleware())->not->toContain('web');
});
