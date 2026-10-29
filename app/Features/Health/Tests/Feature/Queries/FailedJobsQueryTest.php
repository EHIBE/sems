<?php

declare(strict_types=1);

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\FailedJobsQuery;
use App\Features\Health\Tests\Support\FixedSettings;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Illuminate\Database\ConnectionInterface;

function healthFailedJobsCard(?SettingsReader $settings = null): HealthCardData
{
    return new FailedJobsQuery(
        resolve(ConnectionInterface::class),
        new QueueTablesData('jobs', 'failed_jobs'),
        $settings ?? new FixedSettings,
        HealthWorld::display(),
    )->card();
}

function healthFailJobs(int $count): void
{
    for ($number = 1; $number <= $count; $number++) {
        QueueRows::failed("uuid-{$number}");
    }
}

it('is ok when no job has failed', function (): void {
    $card = healthFailedJobsCard();

    expect($card->name)->toBe('Failed jobs')
        ->and($card->value)->toBe('None')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('Alert at 1 or more.')
        ->and($card->summary)->toBe('no job has failed.');
});

it('is critical at the default threshold of one failed job', function (): void {
    healthFailJobs(1);

    $card = healthFailedJobsCard();

    expect($card->value)->toBe('1 failed')
        ->and($card->status)->toBe(HealthStatus::Critical);
});

it('warns below the threshold and goes critical at it', function (int $failed, HealthStatus $expected): void {
    healthFailJobs($failed);

    $card = healthFailedJobsCard(FixedSettings::threshold(SettingKey::HealthFailedJobsThreshold, 3));

    expect($card->status)->toBe($expected)
        ->and($card->detail)->toContain('Alert at 3 or more.');
})->with([
    'one failure' => [1, HealthStatus::Warning],
    'two failures' => [2, HealthStatus::Warning],
    'exactly the threshold' => [3, HealthStatus::Critical],
    'over the threshold' => [5, HealthStatus::Critical],
]);

it('treats a threshold of zero as one so a single failure still alerts', function (): void {
    healthFailJobs(1);

    $card = healthFailedJobsCard(FixedSettings::threshold(SettingKey::HealthFailedJobsThreshold, 0));

    expect($card->status)->toBe(HealthStatus::Critical)
        ->and($card->detail)->toContain('Alert at 1 or more.');
});

it('shows the time of the latest failure', function (): void {
    QueueRows::failed('older', failedAt: '2026-12-14 03:00:00');
    QueueRows::failed('newer', failedAt: '2026-12-14 05:30:00');

    $card = healthFailedJobsCard();

    expect($card->value)->toBe('2 failed')
        ->and($card->detail)->toContain('Latest failure 14 Dec 2026 13:30.')
        ->and($card->summary)->toBe('the latest failure was 14 Dec 2026 13:30.');
});
