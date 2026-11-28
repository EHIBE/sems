<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\AssignedRoundData;
use App\Features\Events\DTOs\AssignedScopesData;
use App\Features\Events\DTOs\VolunteerAssignmentData;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Enums\VolunteerBucket;

interface EventsForVolunteer
{
    /**
     * @return array<int, VolunteerAssignmentData>
     */
    public function assignments(int $userId, ?VolunteerBucket $bucket = null): array;

    /**
     * @return list<AssignedRoundData> Every round assigned to the volunteer with its schedule and matchup, by start time
     */
    public function assignedRounds(int $userId): array;

    public function find(int $userId, int $eventId): ?VolunteerEventData;

    public function isAssigned(int $userId, int $eventId): bool;

    public function assignedScopes(int $userId, int $eventId): AssignedScopesData;

    /**
     * @return list<int> Ids of the volunteer accounts assigned to the event, lowest first (activity is the caller's concern)
     */
    public function assignedUserIds(int $eventId): array;
}
