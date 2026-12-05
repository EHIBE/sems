<?php

declare(strict_types=1);

use App\Features\Verification\Support\QueueAge;
use Carbon\CarbonImmutable;

it('colours the age green below half the threshold, amber up to the threshold and red only past it', function (int $ageSeconds, int $sla, string $band): void {
    expect(QueueAge::band($ageSeconds, $sla))->toBe($band);
})->with([
    'brand new' => [0, 30, 'success'],
    'one second short of half' => [899, 30, 'success'],
    'half the threshold' => [900, 30, 'warning'],
    'one minute short of the threshold' => [1740, 30, 'warning'],
    'exactly the threshold' => [1800, 30, 'warning'],
    'one second past the threshold' => [1801, 30, 'danger'],
    'long past it' => [5400, 30, 'danger'],
    'short threshold green' => [240, 10, 'success'],
    'short threshold amber' => [300, 10, 'warning'],
    'short threshold at the threshold' => [600, 10, 'warning'],
    'short threshold red' => [601, 10, 'danger'],
    'odd threshold green' => [449, 15, 'success'],
    'odd threshold amber' => [450, 15, 'warning'],
]);

it('turns red exactly when the overdue alert is due', function (int $ageSeconds): void {
    expect(QueueAge::band($ageSeconds, 30) === QueueAge::OVERDUE)->toBe(QueueAge::isOverdue($ageSeconds, 30));
})->with([1799, 1800, 1801, 1859, 1860]);

it('measures seconds and whole minutes between two moments and never goes below zero', function (): void {
    $from = CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC');

    expect(QueueAge::minutesBetween($from, $from->addMinutes(12)->addSeconds(59)))->toBe(12);
    expect(QueueAge::minutesBetween($from, $from))->toBe(0);
    expect(QueueAge::minutesBetween($from, $from->subMinutes(5)))->toBe(0);
    expect(QueueAge::secondsBetween($from, $from->addMinutes(30)->addSecond()))->toBe(1801);
    expect(QueueAge::secondsBetween($from, $from->subMinutes(5)))->toBe(0);
});
