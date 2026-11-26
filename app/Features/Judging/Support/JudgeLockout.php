<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Models\Judge;

final readonly class JudgeLockout
{
    /**
     * Clears the failure count and the lock of a judge row the caller holds a write lock on.
     *
     * @return array{failed_attempts: int, locked_until: string|null}|null The state before the clear, or null when nothing was set
     */
    public function clear(Judge $judge): ?array
    {
        if ($judge->failed_attempts === 0 && $judge->locked_until === null) {
            return null;
        }

        $before = [
            'failed_attempts' => $judge->failed_attempts,
            'locked_until' => $judge->locked_until?->utc()->toIso8601String(),
        ];

        $judge->failed_attempts = 0;
        $judge->locked_until = null;
        $judge->save();

        return $before;
    }
}
