<?php

declare(strict_types=1);

namespace App\Features\Judging\Models\Queries;

use App\Features\Events\Contracts\JudgeScoreGuard;
use App\Features\Judging\Models\JudgeScore;

final readonly class EloquentJudgeScoreGuard implements JudgeScoreGuard
{
    public function hasJudgeScores(int $eventId): bool
    {
        return JudgeScore::query()
            ->join('rounds', 'rounds.id', '=', 'judge_scores.round_id')
            ->where('rounds.event_id', $eventId)
            ->exists();
    }
}
