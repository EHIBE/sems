<?php

declare(strict_types=1);

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;

function scheduledEventOf(string $command): Event
{
    resolve(Kernel::class)->all();

    foreach (resolve(Schedule::class)->events() as $event) {
        if (is_string($event->command) && str_contains($event->command, $command)) {
            return $event;
        }
    }

    throw new LogicException("{$command} is not scheduled.");
}

it('runs the nightly backup and its cleanup at night in Manila, not in UTC', function (): void {
    $backup = scheduledEventOf('backup:run');
    $clean = scheduledEventOf('backup:clean');

    expect($backup->expression)->toBe('0 2 * * *');
    expect($backup->command)->toContain('--isolated');
    expect($backup->timezone)->toBe('Asia/Manila');
    expect($backup->withoutOverlapping)->toBeTrue();
    expect($clean->expression)->toBe('30 2 * * *');
    expect($clean->timezone)->toBe('Asia/Manila');
    expect($clean->withoutOverlapping)->toBeTrue();
});

it('schedules the release and the claim expiry every minute and never lets a run overlap', function (): void {
    foreach (['sems:release-due', 'sems:verification:expire-claims'] as $command) {
        $event = scheduledEventOf($command);

        expect($event->expression)->toBe('* * * * *');
        expect($event->withoutOverlapping)->toBeTrue();
    }
});
