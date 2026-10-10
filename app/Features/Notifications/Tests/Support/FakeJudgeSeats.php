<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Features\Judging\Contracts\JudgeSeats;

final class FakeJudgeSeats implements JudgeSeats
{
    /**
     * @var array<string, int>
     */
    private array $seats = [];

    /**
     * @var array<int, list<int>>
     */
    private array $byEvent = [];

    public function seat(int $judgeId, int $assignmentId, int $eventId): self
    {
        $this->seats[$judgeId.':'.$assignmentId] = $eventId;
        $this->byEvent[$eventId][] = $assignmentId;

        return $this;
    }

    public function eventIdOf(int $judgeId, int $assignmentId): ?int
    {
        return $this->seats[$judgeId.':'.$assignmentId] ?? null;
    }

    public function activeAssignmentIds(int $eventId): array
    {
        return $this->byEvent[$eventId] ?? [];
    }
}
