<?php

declare(strict_types=1);

use App\Features\Health\Enums\AlertKind;
use App\Features\Health\Enums\BackupScope;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Enums\ServiceStatus;

it('stores each status as its snake case word', function (): void {
    expect(HealthStatus::Ok->value)->toBe('ok')
        ->and(HealthStatus::Warning->value)->toBe('warning')
        ->and(HealthStatus::Critical->value)->toBe('critical');
});

it('labels each status for the administrator', function (): void {
    expect(HealthStatus::Ok->label())->toBe('OK')
        ->and(HealthStatus::Warning->label())->toBe('Warning')
        ->and(HealthStatus::Critical->label())->toBe('Critical');
});

it('orders the statuses from calm to alarming', function (): void {
    expect(HealthStatus::Ok->severity())->toBeLessThan(HealthStatus::Warning->severity())
        ->and(HealthStatus::Warning->severity())->toBeLessThan(HealthStatus::Critical->severity());
});

it('picks the worse of two statuses whichever comes first', function (HealthStatus $first, HealthStatus $second, HealthStatus $expected): void {
    expect($first->worst($second))->toBe($expected);
})->with([
    'ok and ok' => [HealthStatus::Ok, HealthStatus::Ok, HealthStatus::Ok],
    'ok and warning' => [HealthStatus::Ok, HealthStatus::Warning, HealthStatus::Warning],
    'warning and ok' => [HealthStatus::Warning, HealthStatus::Ok, HealthStatus::Warning],
    'warning and critical' => [HealthStatus::Warning, HealthStatus::Critical, HealthStatus::Critical],
    'critical and ok' => [HealthStatus::Critical, HealthStatus::Ok, HealthStatus::Critical],
]);

it('names the three alert kinds Notifications listens for', function (): void {
    expect(AlertKind::ReleaseLag->value)->toBe('release_lag')
        ->and(AlertKind::FailedJobs->value)->toBe('failed_jobs')
        ->and(AlertKind::SchedulerStale->value)->toBe('scheduler_stale');
});

it('answers a degraded service with 503 and a healthy one with 200', function (): void {
    expect(ServiceStatus::Ok->httpStatus())->toBe(200)
        ->and(ServiceStatus::Degraded->httpStatus())->toBe(503)
        ->and(ServiceStatus::Ok->value)->toBe('ok')
        ->and(ServiceStatus::Degraded->value)->toBe('degraded');
});

it('labels the backup scopes', function (): void {
    expect(BackupScope::Full->label())->toBe('Database and files')
        ->and(BackupScope::Database->label())->toBe('Database only');
});
