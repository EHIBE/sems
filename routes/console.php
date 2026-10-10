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
