<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class VolunteerEventData
{
    /**
     * @param  array<int, SessionData>  $sessions
     * @param  array<int, EntryData>  $entries
     */
    public function __construct(
        public EventData $event,
        public array $sessions,
        public array $entries,
        public PointsTableData $pointsTable,
    ) {}
}
