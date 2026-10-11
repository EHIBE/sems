<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Models\JudgeRoundLock;

final readonly class ProgressSnapshot
{
    /**
     * @param  list<int>  $activeAssignmentIds
     * @param  array<int, JudgeRoundLock>  $latestLocks  The lock with the highest revision of each active assignment
     */
    public function __construct(
        public array $activeAssignmentIds,
        public array $latestLocks,
    ) {}

    public function activeCount(): int
    {
        return count($this->activeAssignmentIds);
    }

    public function lockedCount(): int
    {
        return count($this->lockedRevisions());
    }

    public function isComplete(): bool
    {
        return $this->activeCount() > 0 && $this->lockedCount() === $this->activeCount();
    }

    /**
     * @return array<int, int> The revision each locked active assignment stands on, keyed by assignment id
     */
    public function lockedRevisions(): array
    {
        $revisions = [];

        foreach ($this->activeAssignmentIds as $assignmentId) {
            $lock = $this->latestLocks[$assignmentId] ?? null;

            if ($lock instanceof JudgeRoundLock && $lock->isLocked()) {
                $revisions[$assignmentId] = $lock->revision;
            }
        }

        return $revisions;
    }
}
