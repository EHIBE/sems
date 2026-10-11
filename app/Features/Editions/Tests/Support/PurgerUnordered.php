<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Shared\Rehearsal\RehearsalPurger;

final readonly class PurgerUnordered implements RehearsalPurger
{
    public function __construct(private PurgeLog $log) {}

    public function execute(int $editionId): void
    {
        $this->log->calls[] = 'unordered:'.$editionId;
    }
}
