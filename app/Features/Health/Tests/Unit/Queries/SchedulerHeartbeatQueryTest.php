<?php

declare(strict_types=1);

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\SchedulerHeartbeatQuery;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Cache\Repository;

function healthSchedulerCard(Repository $cache, ?SettingsReader $settings = null): HealthCardData
{
    return new SchedulerHeartbeatQuery(
        $cache,
        $settings ?? new FixedSettings,
        HealthWorld::clock(),
        HealthWorld::display(),
    )->card();
}

it('warns that no tick has been recorded yet', function (): void {
    $card = healthSchedulerCard(HealthWorld::cache());

    expect($card->name)->toBe('Scheduler')
        ->and($card->value)->toBe('No tick yet')
        ->and($card->status)->toBe(HealthStatus::Warning)
        ->and($card->detail)->toContain('schedule:run')
        ->and($card->detail)->toContain('3 minutes')
        ->and($card->summary)->toBe('the scheduler has not recorded a tick.');
});

it('is ok while the last tick is recent', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(30)->getTimestamp());

    $card = healthSchedulerCard($cache);

    expect($card->status)->toBe(HealthStatus::Ok)
        ->and($card->value)->toBe('30 seconds ago')
        ->and($card->detail)->toContain('Last tick 14 Dec 2026 13:59')
        ->and($card->summary)->toBe('the last tick came within the last 3 minutes.');
});

it('sums up a stale scheduler in plain words', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(7200)->getTimestamp());

    expect(healthSchedulerCard($cache)->summary)->toBe('no tick in the last 3 minutes.');
});

it('is ok at exactly the stale limit and critical one second after', function (int $ageSeconds, HealthStatus $expected): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago($ageSeconds)->getTimestamp());

    expect(healthSchedulerCard($cache)->status)->toBe($expected);
})->with([
    'one second short of the limit' => [179, HealthStatus::Ok],
    'exactly the limit' => [180, HealthStatus::Ok],
    'one second over the limit' => [181, HealthStatus::Critical],
    'a long stop' => [7200, HealthStatus::Critical],
]);

it('reads the stale limit from the settings', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::HEARTBEAT, HealthWorld::ago(480)->getTimestamp());

    $lenient = healthSchedulerCard($cache, FixedSettings::threshold(SettingKey::HealthSchedulerStaleMinutes, 10));
    $strict = healthSchedulerCard($cache, FixedSettings::threshold(SettingKey::HealthSchedulerStaleMinutes, 7));

    expect($lenient->status)->toBe(HealthStatus::Ok)
        ->and($lenient->detail)->toContain('10 minutes')
        ->and($strict->status)->toBe(HealthStatus::Critical);
});

it('ignores a cached value that is not a timestamp', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::HEARTBEAT, 'yesterday');

    $card = healthSchedulerCard($cache);

    expect($card->value)->toBe('No tick yet')
        ->and($card->status)->toBe(HealthStatus::Warning);
});
