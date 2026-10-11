<?php

declare(strict_types=1);

use App\Features\Health\Enums\AlertKind;
use App\Features\Health\Support\HealthCacheKeys;

it('keeps the release and recompute timestamps of each edition apart', function (): void {
    expect(HealthCacheKeys::releaseCompleted(1))->toBe('health:release:completed:1')
        ->and(HealthCacheKeys::releaseCompleted(2))->toBe('health:release:completed:2')
        ->and(HealthCacheKeys::standingsRecomputed(1))->toBe('health:standings:recomputed:1')
        ->and(HealthCacheKeys::releaseCompleted(1))->not->toBe(HealthCacheKeys::standingsRecomputed(1));
});

it('throttles each alert kind on its own key', function (): void {
    $keys = array_map(
        HealthCacheKeys::alert(...),
        AlertKind::cases(),
    );

    expect($keys)->toBe([
        'health:alert:release_lag',
        'health:alert:failed_jobs',
        'health:alert:scheduler_stale',
        'health:alert:backup_late',
        'health:alert:disk_space_low',
    ])
        ->and(array_unique($keys))->toHaveCount(5);
});

it('gives every service probe a key of its own', function (): void {
    expect(HealthCacheKeys::serviceProbe('a1'))->toBe('health:service:probe:a1')
        ->and(HealthCacheKeys::serviceProbe('b2'))->not->toBe(HealthCacheKeys::serviceProbe('a1'))
        ->and(HealthCacheKeys::serviceProbe('a1'))->not->toBe(HealthCacheKeys::SERVICE_PROBE);
});

it('uses distinct fixed keys for the heartbeat, the Reverb reading, the backup marker and the service probe', function (): void {
    $keys = [
        HealthCacheKeys::HEARTBEAT,
        HealthCacheKeys::REVERB_READING,
        HealthCacheKeys::BACKUP_REQUESTED,
        HealthCacheKeys::SERVICE_PROBE,
    ];

    expect(array_unique($keys))->toHaveCount(4);
});
