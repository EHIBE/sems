<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Schedule\ScheduleLoader;
use Illuminate\Console\OutputStyle;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Seeder;

final class ScheduleSeeder extends Seeder
{
    public function run(ScheduleLoader $loader, ConnectionInterface $database): void
    {
        $report = $database->transaction($loader->load(...));

        $this->say($report === null
            ? 'The VIVOMARISTA schedule is already seeded. Nothing was changed.'
            : 'Seeded '.$report['events'].' events, '.$report['sessions'].' sessions and '.$report['rounds'].' rounds.');
    }

    private function say(string $message): void
    {
        if (app()->bound(OutputStyle::class)) {
            app(OutputStyle::class)->writeln($message);
        }
    }
}
