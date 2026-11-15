<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Shared\Support\ScenarioClock;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\DemoCalendar;
use Database\Seeders\Demo\DemoClockScope;
use Database\Seeders\Demo\DemoCredentials;
use Database\Seeders\Demo\DemoGuard;
use Database\Seeders\Demo\DemoRunner;
use Database\Seeders\Demo\DemoScenario;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Seeder;

final class DemoIntramuralsSeeder extends Seeder
{
    public function run(DemoGuard $guard, DemoClockScope $clockScope, ConnectionInterface $database): void
    {
        $refusal = $guard->refusalToSeed();

        if ($refusal !== null) {
            $this->command->error($refusal);

            return;
        }

        $now = CarbonImmutable::now();
        $calendar = DemoCalendar::around($now);
        $credentials = new DemoCredentials;
        $clock = new ScenarioClock($calendar->firstDay->subDay());

        $noticeWasSeeded = $clockScope->run($clock, fn (): bool => $database->transaction(
            fn (): bool => $this->container->make(DemoRunner::class)->seed($clock, $calendar, $credentials, $now),
        ));

        $this->report($calendar, $credentials, $noticeWasSeeded);
    }

    private function report(DemoCalendar $calendar, DemoCredentials $credentials, bool $noticeWasSeeded): void
    {
        $this->command->info(sprintf(
            'Vivo Marista demo edition "%s" seeded. Day 0 is %s, today is Day %d and Day %d is %s (Asia/Manila). Generated credentials, shown once and never stored:',
            DemoScenario::EDITION_NAME,
            $calendar->firstDay->toDateString(),
            DemoScenario::TODAY_DAY,
            DemoScenario::LAST_DAY,
            $calendar->lastDay()->toDateString(),
        ));
        $this->command->table(['Account', 'Username or handle', 'Password or PIN'], $credentials->rows());

        if ($noticeWasSeeded) {
            $this->command->warn('The privacy notice was empty, so a demo placeholder was saved. sems:demo:purge clears it again.');
        }

        $this->command->warn('Run the queue worker and Reverb to see notifications, and the scheduler or sems:release-due to release results as their time passes.');
        $this->command->warn('Staff sign in with their email, volunteers with their username. Deactivate the demo accounts after the demo with php artisan sems:demo:purge --force.');
    }
}
