<?php

declare(strict_types=1);

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\ReverbReadingData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\ReverbConnectionQuery;
use App\Features\Health\Support\ReverbReadings;
use App\Features\Health\Tests\Support\HealthWorld;
use Illuminate\Cache\Repository;

function healthReverbCard(ReverbTargetData $target, Repository $cache): HealthCardData
{
    return new ReverbConnectionQuery(
        $target,
        new ReverbReadings($cache),
        HealthWorld::clock(),
        HealthWorld::display(),
    )->card();
}

it('warns that Reverb is not the broadcast driver', function (): void {
    $card = healthReverbCard(new ReverbTargetData('127.0.0.1', 8080, false), HealthWorld::cache());

    expect($card->name)->toBe('Reverb')
        ->and($card->value)->toBe('Not in use')
        ->and($card->status)->toBe(HealthStatus::Warning)
        ->and($card->detail)->toContain('poll the database');
});

it('warns that the connection has not been checked yet and never probes by itself', function (): void {
    $card = healthReverbCard(new ReverbTargetData('127.0.0.1', 8080, true), HealthWorld::cache());

    expect($card->value)->toBe('Not checked')
        ->and($card->status)->toBe(HealthStatus::Warning)
        ->and($card->detail)->toContain('127.0.0.1:8080');
});

it('is ok when the last reading reached Reverb', function (): void {
    $cache = HealthWorld::cache();
    new ReverbReadings($cache)->store(new ReverbReadingData(true, HealthWorld::ago(20)));

    $card = healthReverbCard(new ReverbTargetData('127.0.0.1', 8080, true), $cache);

    expect($card->value)->toBe('Reachable')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('checked 20 seconds ago');
});

it('is critical when the last reading could not reach Reverb', function (): void {
    $cache = HealthWorld::cache();
    new ReverbReadings($cache)->store(new ReverbReadingData(false, HealthWorld::ago(20)));

    $card = healthReverbCard(new ReverbTargetData('127.0.0.1', 8080, true), $cache);

    expect($card->value)->toBe('Unreachable')
        ->and($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('supervisor');
});

it('ignores a stored reading that has the wrong shape', function (): void {
    $cache = HealthWorld::cache();
    $cache->put('health:reverb:reading', ['reachable' => 'yes', 'checked_at' => 'now'], 60);

    $card = healthReverbCard(new ReverbTargetData('127.0.0.1', 8080, true), $cache);

    expect($card->value)->toBe('Not checked');
});

it('writes a reading with the one-day retention and reads it back', function (): void {
    $cache = HealthWorld::cache();
    $readings = new ReverbReadings($cache);

    expect($readings->latest())->toBeNull();

    $readings->store(new ReverbReadingData(true, HealthWorld::now()));
    $reading = $readings->latest();

    expect($reading)->toBeInstanceOf(ReverbReadingData::class);
    expect($reading?->isReachable)->toBeTrue();
    expect($reading?->checkedAt->equalTo(HealthWorld::now()))->toBeTrue();
    expect(ReverbReadings::KEEP_SECONDS)->toBe(86400);
});
