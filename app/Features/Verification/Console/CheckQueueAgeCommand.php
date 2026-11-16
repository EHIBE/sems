<?php

declare(strict_types=1);

namespace App\Features\Verification\Console;

use App\Features\Verification\Actions\CheckQueueAgeAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class CheckQueueAgeCommand extends Command
{
    protected $signature = 'sems:verification:check-queue-age';

    protected $description = 'Alert the tabulators when the oldest waiting result is older than the queue age threshold';

    public function handle(CheckQueueAgeAction $action): int
    {
        $raised = $action->execute(ActorData::system());

        $this->info("Raised {$raised} queue age alerts.");

        return self::SUCCESS;
    }
}
