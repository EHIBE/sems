<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\Models\JudgeAssignment;

final readonly class RoundProgress
{
    public function __construct(private LockLedger $ledger) {}

    public function snapshot(int $setupId, int $roundId): ProgressSnapshot
    {
        $activeIds = array_values(JudgeAssignment::query()
            ->where('judging_setup_id', $setupId)
            ->whereNull('removed_at')
            ->orderBy('id')
            ->get(['id', 'judging_setup_id', 'judge_id', 'removed_at'])
            ->map(static fn (JudgeAssignment $assignment): int => $assignment->id)
            ->all());

        return new ProgressSnapshot($activeIds, $this->ledger->latestPerAssignment($roundId, $activeIds));
    }
}
