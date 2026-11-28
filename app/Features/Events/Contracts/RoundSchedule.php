<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\EventSpanData;
use App\Features\Events\DTOs\ScheduledRoundData;

interface RoundSchedule
{
    /**
     * @param  list<int>  $eventIds
     * @return array<int, list<ScheduledRoundData>> The rounds of each event in sequence order with their sides resolved, keyed by event id
     */
    public function forEvents(array $eventIds): array;

    /**
     * @param  list<int>  $roundIds
     * @return array<int, ScheduledRoundData> The rounds found with their sides resolved, keyed by round id
     */
    public function findMany(array $roundIds): array;

    /**
     * @param  list<int>  $eventIds
     * @return array<int, EventSpanData> The first start and last end of the scheduled rounds of each event, keyed by event id
     */
    public function spans(array $eventIds): array;
}
