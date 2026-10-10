<?php

declare(strict_types=1);

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\LastReleaseRunQuery;
use App\Features\Health\Support\HealthCacheKeys;
use App\Features\Health\Tests\Support\FixedEditions;
use App\Features\Health\Tests\Support\HealthWorld;
use Illuminate\Cache\Repository;

function healthLastReleaseCard(Repository $cache, ?FixedEditions $editions = null): HealthCardData
{
    return new LastReleaseRunQuery(
        $editions ?? FixedEditions::withActive(),
        $cache,
        HealthWorld::clock(),
        HealthWorld::display(),
    )->card();
}

it('says so when no real edition is active', function (): void {
    $card = healthLastReleaseCard(HealthWorld::cache(), FixedEditions::none());

    expect($card->name)->toBe('Last release run')
        ->and($card->value)->toBe('No active edition')
        ->and($card->status)->toBe(HealthStatus::Ok);
});

it('says no release has happened yet', function (): void {
    $card = healthLastReleaseCard(HealthWorld::cache());

    expect($card->value)->toBe('None yet')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('No release has completed')
        ->and($card->detail)->toContain('No standings recompute has been recorded');
});

it('shows the last release and the last standings recompute', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::releaseCompleted(1), HealthWorld::ago(600)->getTimestamp());
    $cache->forever(HealthCacheKeys::standingsRecomputed(1), HealthWorld::ago(120)->getTimestamp());

    $card = healthLastReleaseCard($cache);

    expect($card->value)->toBe('10 minutes ago')
        ->and($card->detail)->toContain('last released 14 Dec 2026 13:50')
        ->and($card->detail)->toContain('last recomputed 14 Dec 2026 13:58');
});

it('reads only the timestamps of the active edition', function (): void {
    $cache = HealthWorld::cache();
    $cache->forever(HealthCacheKeys::releaseCompleted(2), HealthWorld::ago(60)->getTimestamp());
    $cache->forever(HealthCacheKeys::standingsRecomputed(2), HealthWorld::ago(60)->getTimestamp());

    $card = healthLastReleaseCard($cache, FixedEditions::withActive(1));

    expect($card->value)->toBe('None yet');
});
