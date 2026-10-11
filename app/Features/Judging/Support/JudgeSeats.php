<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;

final readonly class JudgeSeats
{
    public function activeOf(JudgeContext $context, bool $lock = false): JudgeAssignment
    {
        $setup = JudgingSetup::query()->where('event_id', $context->eventId)->first(['id', 'event_id']);

        if (! $setup instanceof JudgingSetup) {
            throw NotFoundException::for('judge assignment');
        }

        $query = JudgeAssignment::query()
            ->where('judging_setup_id', $setup->id)
            ->where('judge_id', $context->judgeId)
            ->whereNull('removed_at');

        return ($lock ? $query->lockForUpdate() : $query)->first() ?? throw NotFoundException::for('judge assignment');
    }

    /**
     * @return list<string> The PIN hashes of the other active assignments of the judge
     */
    public function otherActivePinHashes(int $judgeId, int $setupId): array
    {
        return array_values(JudgeAssignment::query()
            ->where('judge_id', $judgeId)
            ->where('judging_setup_id', '<>', $setupId)
            ->whereNull('removed_at')
            ->get(['id', 'judge_id', 'judging_setup_id', 'pin_hash', 'removed_at'])
            ->map(static fn (JudgeAssignment $assignment): string => $assignment->pin_hash)
            ->all());
    }

    public function eventIdOf(JudgeAssignment $assignment): int
    {
        $eventId = JudgingSetup::query()->whereKey($assignment->judging_setup_id)->value('event_id');

        return is_numeric($eventId) ? (int) $eventId : throw NotFoundException::for('judging setup');
    }

    public function find(int $assignmentId, bool $lock = false): JudgeAssignment
    {
        $query = JudgeAssignment::query()->whereKey($assignmentId);

        return ($lock ? $query->lockForUpdate() : $query)->first() ?? throw NotFoundException::for('judge assignment');
    }
}
