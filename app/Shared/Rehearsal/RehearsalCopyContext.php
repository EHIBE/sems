<?php

declare(strict_types=1);

namespace App\Shared\Rehearsal;

use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;

final class RehearsalCopyContext
{
    /**
     * @var array<string, array<int, int>>
     */
    private array $maps = [];

    /**
     * @var list<int>
     */
    private array $volunteerUserIds = [];

    /**
     * @var list<int>
     */
    private array $judgeAssignmentIds = [];

    public function __construct(
        public readonly int $sourceEditionId,
        public readonly int $targetEditionId,
        public readonly ActorData $actor,
        public readonly CarbonImmutable $now,
    ) {}

    public function remember(string $table, int $sourceId, int $copyId): void
    {
        $this->maps[$table][$sourceId] = $copyId;
    }

    public function mapped(string $table, int $sourceId): ?int
    {
        return $this->maps[$table][$sourceId] ?? null;
    }

    /**
     * @return array<int, int>
     */
    public function map(string $table): array
    {
        return $this->maps[$table] ?? [];
    }

    /**
     * @return list<int>
     */
    public function sourceIds(string $table): array
    {
        return array_keys($this->map($table));
    }

    /**
     * @param  list<int>  $userIds
     */
    public function addVolunteers(array $userIds): void
    {
        array_push($this->volunteerUserIds, ...$userIds);
    }

    public function addJudgeAssignment(int $assignmentId): void
    {
        $this->judgeAssignmentIds[] = $assignmentId;
    }

    /**
     * @return list<int>
     */
    public function volunteerUserIds(): array
    {
        return $this->volunteerUserIds;
    }

    /**
     * @return list<int>
     */
    public function judgeAssignmentIds(): array
    {
        return $this->judgeAssignmentIds;
    }
}
