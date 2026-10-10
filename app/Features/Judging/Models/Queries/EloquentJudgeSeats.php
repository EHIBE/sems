<?php

declare(strict_types=1);

namespace App\Features\Judging\Models\Queries;

use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Judging\Models\JudgeAssignment;

final readonly class EloquentJudgeSeats implements JudgeSeats
{
    public function eventIdOf(int $judgeId, int $assignmentId): ?int
    {
        $eventId = JudgeAssignment::query()
            ->join('judging_setups', 'judging_setups.id', '=', 'judge_assignments.judging_setup_id')
            ->where('judge_assignments.id', $assignmentId)
            ->where('judge_assignments.judge_id', $judgeId)
            ->whereNull('judge_assignments.removed_at')
            ->value('judging_setups.event_id');

        return is_numeric($eventId) ? (int) $eventId : null;
    }

    public function activeAssignmentIds(int $eventId): array
    {
        $ids = [];

        $assignmentIds = JudgeAssignment::query()
            ->join('judging_setups', 'judging_setups.id', '=', 'judge_assignments.judging_setup_id')
            ->where('judging_setups.event_id', $eventId)
            ->whereNull('judge_assignments.removed_at')
            ->orderBy('judge_assignments.id')
            ->pluck('judge_assignments.id');

        foreach ($assignmentIds as $assignmentId) {
            if (is_numeric($assignmentId)) {
                $ids[] = (int) $assignmentId;
            }
        }

        return $ids;
    }
}
