<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use Database\Seeders\Demo\DemoAdvancer;
use Database\Seeders\Demo\DemoGuard;
use Database\Seeders\Demo\DemoPurger;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sems:demo:advance', function (DemoGuard $guard, DemoAdvancer $advancer): int {
    $refusal = $guard->refusalForEnvironment();
    $edition = DemoGuard::demoEdition();

    if ($refusal !== null || ! $edition instanceof Edition || $edition->status !== EditionStatus::Active) {
        $this->error($refusal ?? 'No active demo edition. Run php artisan db:seed --class=DemoIntramuralsSeeder first.');

        return Command::FAILURE;
    }

    $this->info($advancer->advance($edition));

    return Command::SUCCESS;
})->purpose('Move the local Vivo Marista demo one step forward through the real Actions');

Artisan::command('sems:demo:purge {--force : Purge without asking}', function (DemoGuard $guard, DemoPurger $purger): int {
    $refusal = $guard->refusalForEnvironment();
    $edition = DemoGuard::demoEdition();

    if ($refusal !== null || ! $edition instanceof Edition || $edition->status === EditionStatus::Closed) {
        $this->error($refusal ?? 'No open demo edition to purge.');

        return Command::FAILURE;
    }

    if ($this->option('force') !== true && ! $this->confirm('Delete every result of the demo edition, close it and deactivate the demo accounts?')) {
        $this->warn('Nothing was changed.');

        return Command::FAILURE;
    }

    $deactivated = $purger->purge($edition);
    $this->call('sems:release-due');
    $this->info("The demo edition was purged and closed, and {$deactivated} demo accounts were deactivated.");
    $this->warn('Deactivate demo.jpg from another admin account in the admin panel: an admin cannot deactivate itself.');

    return Command::SUCCESS;
})->purpose('Clear the local Vivo Marista demo, close the demo edition and deactivate the demo accounts');

Schedule::command('sems:idempotency:prune')->daily()->withoutOverlapping();
Schedule::command('sems:verification:expire-claims')->everyMinute()->withoutOverlapping();
Schedule::command('sems:verification:check-queue-age')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('sems:release-due')->everyMinute()->withoutOverlapping();
Schedule::command('sems:health:heartbeat')->everyMinute();
Schedule::command('sems:health:backup-frequent')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('backup:run --isolated')->dailyAt('02:00')->timezone(config()->string('sems.display_timezone'))->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('02:30')->timezone(config()->string('sems.display_timezone'))->withoutOverlapping();
