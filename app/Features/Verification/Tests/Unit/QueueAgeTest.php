<?php

declare(strict_types=1);

use App\Features\Verification\Support\QueueAge;
use Carbon\CarbonImmutable;

it('colours the age green below half the threshold, amber below the threshold and red from the threshold on', function (int $age, int $sla, string $band): void {
    expect(QueueAge::band($age, $sla))->toBe($band);
})->with([
    'brand new' => [0, 30, 'success'],
    'one minute short of half' => [14, 30, 'success'],
    'half the threshold' => [15, 30, 'warning'],
    'one minute short of the threshold' => [29, 30, 'warning'],
    'the threshold' => [30, 30, 'danger'],
    'long past it' => [90, 30, 'danger'],
    'short threshold green' => [4, 10, 'success'],
    'short threshold amber' => [5, 10, 'warning'],
    'short threshold red' => [10, 10, 'danger'],
    'odd threshold green' => [7, 15, 'success'],
    'odd threshold amber' => [8, 15, 'warning'],
]);

it('measures whole minutes between two moments and never goes below zero', function (): void {
    $from = CarbonImmutable::parse('2026-12-14 05:00:00', 'UTC');

    expect(QueueAge::minutesBetween($from, $from->addMinutes(12)->addSeconds(59)))->toBe(12);
    expect(QueueAge::minutesBetween($from, $from))->toBe(0);
    expect(QueueAge::minutesBetween($from, $from->subMinutes(5)))->toBe(0);
});
