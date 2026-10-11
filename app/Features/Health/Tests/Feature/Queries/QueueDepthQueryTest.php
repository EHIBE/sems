<?php

declare(strict_types=1);

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\QueueTablesData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Models\Queries\QueueDepthQuery;
use App\Features\Health\Tests\Support\HealthWorld;
use App\Features\Health\Tests\Support\QueueRows;
use Illuminate\Database\ConnectionInterface;

function healthQueueCard(int $warningAfter = 5, int $criticalAfter = 15): HealthCardData
{
    return new QueueDepthQuery(
        resolve(ConnectionInterface::class),
        new QueueTablesData('jobs', 'failed_jobs'),
        HealthWorld::clock(),
        $warningAfter,
        $criticalAfter,
    )->card();
}

function healthTimestampAgo(int $seconds): int
{
    return HealthWorld::ago($seconds)->getTimestamp();
}

it('is ok and empty when nothing is queued', function (): void {
    $card = healthQueueCard();

    expect($card->name)->toBe('Queue depth')
        ->and($card->value)->toBe('0 waiting')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('0 running, 0 delayed.');
});

it('counts waiting, running and delayed jobs apart', function (): void {
    QueueRows::waiting(healthTimestampAgo(60));
    QueueRows::waiting(healthTimestampAgo(120));
    QueueRows::waiting(healthTimestampAgo(30));
    QueueRows::waiting(healthTimestampAgo(40), healthTimestampAgo(10));
    QueueRows::waiting(healthTimestampAgo(50), healthTimestampAgo(5));
    QueueRows::waiting(HealthWorld::now()->getTimestamp() + 600);

    $card = healthQueueCard();

    expect($card->value)->toBe('3 waiting')
        ->and($card->detail)->toContain('2 running, 1 delayed.')
        ->and($card->detail)->toContain('Oldest waiting job: 2 min.');
});

it('judges the age of the oldest waiting job', function (int $waitingSeconds, HealthStatus $expected): void {
    QueueRows::waiting(healthTimestampAgo($waitingSeconds));

    expect(healthQueueCard()->status)->toBe($expected);
})->with([
    'just queued' => [10, HealthStatus::Ok],
    'exactly the warning age' => [300, HealthStatus::Ok],
    'one second over the warning age' => [301, HealthStatus::Warning],
    'exactly the critical age' => [900, HealthStatus::Warning],
    'one second over the critical age' => [901, HealthStatus::Critical],
]);

it('ignores a running job when it measures the waiting age', function (): void {
    QueueRows::waiting(healthTimestampAgo(3600), healthTimestampAgo(3500));

    $card = healthQueueCard();

    expect($card->value)->toBe('0 waiting')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('1 running');
});

it('ignores a delayed job that is not yet available', function (): void {
    QueueRows::waiting(HealthWorld::now()->getTimestamp() + 7200);

    $card = healthQueueCard();

    expect($card->value)->toBe('0 waiting')
        ->and($card->status)->toBe(HealthStatus::Ok)
        ->and($card->detail)->toContain('1 delayed');
});

it('uses the warning and critical ages it is given', function (): void {
    QueueRows::waiting(healthTimestampAgo(150));

    expect(healthQueueCard(1, 10)->status)->toBe(HealthStatus::Warning)
        ->and(healthQueueCard(1, 2)->status)->toBe(HealthStatus::Critical)
        ->and(healthQueueCard(3, 10)->status)->toBe(HealthStatus::Ok);
});

it('documents the default ages', function (): void {
    expect(QueueDepthQuery::WARNING_AFTER_MINUTES)->toBe(5)
        ->and(QueueDepthQuery::CRITICAL_AFTER_MINUTES)->toBe(15);
});
