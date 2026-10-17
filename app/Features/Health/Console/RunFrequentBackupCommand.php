<?php

declare(strict_types=1);

namespace App\Features\Health\Console;

use App\Features\Health\Actions\RunFrequentBackupAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class RunFrequentBackupCommand extends Command
{
    protected $signature = 'sems:health:backup-frequent';

    protected $description = 'Queue a database-only backup when the frequent backup flag is on';

    public function handle(RunFrequentBackupAction $action): int
    {
        $queued = $action->execute(ActorData::system());

        $this->info($queued ? 'Queued a database backup.' : 'No backup queued.');

        return self::SUCCESS;
    }
}
