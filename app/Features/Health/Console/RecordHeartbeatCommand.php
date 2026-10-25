<?php

declare(strict_types=1);

namespace App\Features\Health\Console;

use App\Features\Health\Actions\RecordHeartbeatAction;
use Illuminate\Console\Command;

final class RecordHeartbeatCommand extends Command
{
    protected $signature = 'sems:health:heartbeat';

    protected $description = 'Record that the scheduler is running, for the scheduler health card';

    public function handle(RecordHeartbeatAction $action): int
    {
        $action->execute();

        return self::SUCCESS;
    }
}
