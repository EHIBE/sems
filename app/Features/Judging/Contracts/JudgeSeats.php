<?php

declare(strict_types=1);

namespace App\Features\Judging\Contracts;

interface JudgeSeats
{
    public function eventIdOf(int $judgeId, int $assignmentId): ?int;

    /**
     * @return list<int>
     */
    public function activeAssignmentIds(int $eventId): array;
}
