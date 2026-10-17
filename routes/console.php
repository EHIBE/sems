<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('sems:idempotency:prune')->daily()->withoutOverlapping();
Schedule::command('sems:verification:expire-claims')->everyMinute()->withoutOverlapping();
Schedule::command('sems:verification:check-queue-age')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('sems:release-due')->everyMinute()->withoutOverlapping();
Schedule::command('sems:health:heartbeat')->everyMinute();
Schedule::command('sems:health:backup-frequent')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('backup:run --isolated')->dailyAt('02:00')->timezone(config()->string('sems.display_timezone'))->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('02:30')->timezone(config()->string('sems.display_timezone'))->withoutOverlapping();
