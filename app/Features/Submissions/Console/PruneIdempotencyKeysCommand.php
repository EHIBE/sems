<?php

declare(strict_types=1);

namespace App\Features\Submissions\Console;

use App\Features\Submissions\Actions\PruneIdempotencyKeysAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;

final class PruneIdempotencyKeysCommand extends Command
{
    protected $signature = 'sems:idempotency:prune';

    protected $description = 'Delete the idempotency keys that have expired';

    public function handle(PruneIdempotencyKeysAction $action): int
    {
        $deleted = $action->execute(ActorData::system());

        $this->info("Pruned {$deleted} idempotency keys.");

        return self::SUCCESS;
    }
}
