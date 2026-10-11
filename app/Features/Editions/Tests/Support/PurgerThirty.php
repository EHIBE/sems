<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(30)]
final readonly class PurgerThirty implements RehearsalPurger
{
    public function __construct(private PurgeLog $log) {}

    public function execute(int $editionId): void
    {
        $this->log->calls[] = 'thirty:'.$editionId;
    }
}
