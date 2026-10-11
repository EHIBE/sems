<?php

declare(strict_types=1);

namespace App\Features\Events\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class JudgedEventSaved implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $editionId,
        public int $eventId,
        public string $eventName,
    ) {}
}
