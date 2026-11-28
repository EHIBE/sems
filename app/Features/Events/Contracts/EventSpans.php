<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\EventSpanData;

interface EventSpans
{
    /**
     * @param  list<int>  $eventIds
     * @return array<int, EventSpanData> The first start and last end of each event over its rounds and sessions, keyed by event id. Events with nothing scheduled are absent
     */
    public function forEvents(array $eventIds): array;
}
