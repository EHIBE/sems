<?php

declare(strict_types=1);

namespace App\Features\Events\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ScheduleChanged implements ShouldDispatchAfterCommit
{
    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $sessionId,
        public int $changedByUserId,
        public array $before,
        public array $after,
    ) {}
}
