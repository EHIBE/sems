<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

interface EventResultGuard
{
    public function hasResults(int $eventId): bool;
}
