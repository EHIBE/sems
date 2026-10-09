<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

interface EventAvailability
{
    public function acceptsResults(int $eventId): bool;
}
