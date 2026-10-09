<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\VolunteerAssignmentData;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Enums\VolunteerBucket;

interface EventsForVolunteer
{
    /**
     * @return array<int, VolunteerAssignmentData>
     */
    public function assignments(int $userId, ?VolunteerBucket $bucket = null): array;

    public function find(int $userId, int $eventId): ?VolunteerEventData;

    public function isAssigned(int $userId, int $eventId): bool;
}
