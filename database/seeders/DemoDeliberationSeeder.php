<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Models\Edition;
use Database\Seeders\Demo\DemoAdvancer;
use Database\Seeders\Demo\DemoGuard;
use Illuminate\Database\Seeder;

final class DemoDeliberationSeeder extends Seeder
{
    public function run(DemoGuard $guard, DemoAdvancer $advancer): void
    {
        if ($guard->refusalForEnvironment() === null && ! DemoGuard::demoEdition() instanceof Edition) {
            $this->call(DemoIntramuralsSeeder::class);
        }

        $refusal = $guard->refusalForEnvironment();
        $edition = DemoGuard::demoEdition();

        if ($refusal !== null || ! $edition instanceof Edition || $edition->status !== EditionStatus::Active) {
            $this->command->error($refusal ?? 'No active demo edition to play to the end. Nothing was changed.');

            return;
        }

        do {
            $step = $advancer->advance($edition);
        } while ($step !== DemoAdvancer::NOTHING_LEFT);

        $this->command->info('Every scored event of the demo edition is locked. Sign in as COA and start the final deliberation.');
    }
}
