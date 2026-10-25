<?php

declare(strict_types=1);

use App\Features\Health\Support\DisplayTime;
use Carbon\CarbonImmutable;
use Illuminate\Config\Repository;

it('shows a moment in the display timezone', function (): void {
    $display = new DisplayTime(new Repository(['sems' => ['display_timezone' => 'Asia/Manila']]));

    expect($display->format(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBe('14 Dec 2026 14:00');
});

it('follows a configured timezone', function (): void {
    $display = new DisplayTime(new Repository(['sems' => ['display_timezone' => 'UTC']]));

    expect($display->timezone())->toBe('UTC')
        ->and($display->format(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBe('14 Dec 2026 06:00');
});

it('falls back to Manila when the timezone is missing or blank', function (mixed $configured): void {
    $display = new DisplayTime(new Repository(['sems' => ['display_timezone' => $configured]]));

    expect($display->timezone())->toBe('Asia/Manila');
})->with([
    'blank' => '',
    'a number' => 5,
    'nothing' => null,
]);

it('says how long ago a moment was', function (string $interval, string $expected): void {
    $display = new DisplayTime(new Repository);
    $now = CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC');

    expect($display->ago($now->modify('-'.$interval), $now))->toBe($expected);
})->with([
    'seconds' => ['30 seconds', '30 seconds ago'],
    'one minute' => ['1 minute', '1 minute ago'],
    'minutes' => ['5 minutes', '5 minutes ago'],
    'an hour' => ['1 hour', '1 hour ago'],
    'days' => ['3 days', '3 days ago'],
]);
