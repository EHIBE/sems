<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Events\Contracts\JudgeScoreGuard;

final readonly class NoJudgeScores implements JudgeScoreGuard
{
    public function hasJudgeScores(int $eventId): bool
    {
        return false;
    }
}
