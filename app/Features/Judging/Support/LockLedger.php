<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Models\JudgeRoundLock;

final readonly class LockLedger
{
    public function latest(int $assignmentId, int $roundId): ?JudgeRoundLock
    {
        return JudgeRoundLock::query()
            ->where('judge_assignment_id', $assignmentId)
            ->where('round_id', $roundId)
            ->orderByDesc('revision')
            ->first();
    }

    /**
     * @param  list<int>  $assignmentIds
     * @return array<int, JudgeRoundLock> The lock with the highest revision of each assignment
     */
    public function latestPerAssignment(int $roundId, array $assignmentIds): array
    {
        if ($assignmentIds === []) {
            return [];
        }

        $locks = JudgeRoundLock::query()
            ->where('round_id', $roundId)
            ->whereIn('judge_assignment_id', $assignmentIds)
            ->orderBy('revision')
            ->get();

        $latest = [];

        foreach ($locks as $lock) {
            $latest[$lock->judge_assignment_id] = $lock;
        }

        return $latest;
    }

    /**
     * @param  list<int>  $roundIds
     * @return array<int, JudgeRoundLock> The lock with the highest revision of the assignment in each round
     */
    public function latestPerRound(int $assignmentId, array $roundIds): array
    {
        if ($roundIds === []) {
            return [];
        }

        $locks = JudgeRoundLock::query()
            ->where('judge_assignment_id', $assignmentId)
            ->whereIn('round_id', $roundIds)
            ->orderBy('revision')
            ->get();

        $latest = [];

        foreach ($locks as $lock) {
            $latest[$lock->round_id] = $lock;
        }

        return $latest;
    }

    public function isLocked(?JudgeRoundLock $latest): bool
    {
        return $latest instanceof JudgeRoundLock && $latest->isLocked();
    }

    public function currentRevision(?JudgeRoundLock $latest): int
    {
        if (! $latest instanceof JudgeRoundLock) {
            return 1;
        }

        return $latest->isLocked() ? $latest->revision : $latest->revision + 1;
    }
}
