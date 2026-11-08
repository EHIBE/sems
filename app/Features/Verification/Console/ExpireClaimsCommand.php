<?php

declare(strict_types=1);

namespace App\Features\Verification\Console;

use App\Features\Verification\Actions\ExpireClaimsAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class ExpireClaimsCommand extends Command
{
    protected $signature = 'sems:verification:expire-claims';

    protected $description = 'Send results whose review claim has expired back to the review queue';

    public function handle(ExpireClaimsAction $action): int
    {
        $expired = $action->execute(ActorData::system());

        $this->info("Released {$expired->released} claims, dropped {$expired->discarded} stale claims, skipped {$expired->conflicted} that changed meanwhile.");

        return self::SUCCESS;
    }
}
