<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('uss:idempotency:prune')->daily()->withoutOverlapping();
Schedule::command('uss:verification:expire-claims')->everyMinute()->withoutOverlapping();
Schedule::command('uss:verification:check-queue-age')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('uss:release-due')->everyMinute()->withoutOverlapping();
Schedule::command('uss:health:heartbeat')->everyMinute();
Schedule::command('uss:health:backup-frequent')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('backup:run --isolated')->dailyAt('02:00')->timezone(config()->string('uss.display_timezone'))->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('02:30')->timezone(config()->string('uss.display_timezone'))->withoutOverlapping();
