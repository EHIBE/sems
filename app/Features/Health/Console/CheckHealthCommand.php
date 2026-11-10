<?php

declare(strict_types=1);

namespace App\Features\Health\Console;

use App\Features\Health\Actions\EvaluateHealthAlertsAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class CheckHealthCommand extends Command
{
    protected $signature = 'sems:health:check';

    protected $description = 'Alert the admins when the release lags, jobs fail or the scheduler stops';

    public function handle(EvaluateHealthAlertsAction $action): int
    {
        $raised = $action->execute(ActorData::system());

        $this->info("Raised {$raised} health alerts.");

        return self::SUCCESS;
    }
}
