<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Events\Contracts\EventResultGuard;

final readonly class NoEventResults implements EventResultGuard
{
    public function hasResults(int $eventId): bool
    {
        return false;
    }
}
