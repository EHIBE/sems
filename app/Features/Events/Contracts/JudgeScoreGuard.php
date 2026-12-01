<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

interface JudgeScoreGuard
{
    public function hasJudgeScores(int $eventId): bool;
}
