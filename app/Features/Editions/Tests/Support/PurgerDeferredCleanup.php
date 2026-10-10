<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Database\Connection;

#[PurgeOrder(15)]
final readonly class PurgerDeferredCleanup implements RehearsalPurger
{
    public function __construct(
        private PurgeLog $log,
        private Connection $database,
    ) {}

    public function execute(int $editionId): void
    {
        $this->log->calls[] = 'deferred:registered:'.$editionId;

        $this->database->afterCommit(function () use ($editionId): void {
            $this->log->calls[] = 'deferred:ran:'.$editionId;
        });
    }
}
