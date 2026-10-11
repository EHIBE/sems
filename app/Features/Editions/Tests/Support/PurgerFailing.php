<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use RuntimeException;

#[PurgeOrder(25)]
final readonly class PurgerFailing implements RehearsalPurger
{
    public function execute(int $editionId): void
    {
        throw new RuntimeException('A purger failed.');
    }
}
