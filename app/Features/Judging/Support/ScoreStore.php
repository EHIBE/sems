<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Models\JudgeScore;
use App\Shared\Support\Clock;

final readonly class ScoreStore
{
    private const array UNIQUE_BY = ['judge_assignment_id', 'round_id', 'event_entry_id', 'criterion_id', 'revision'];

    private const int CHUNK_SIZE = 100;

    public function __construct(private Clock $clock) {}

    /**
     * @param  list<ScoreInputData>  $scores
     */
    public function upsert(int $assignmentId, int $roundId, int $revision, array $scores): void
    {
        if ($scores === []) {
            return;
        }

        $stamp = $this->clock->now()->utc()->format('Y-m-d H:i:s');
        $rows = [];

        foreach ($scores as $score) {
            $rows[] = [
                'judge_assignment_id' => $assignmentId,
                'round_id' => $roundId,
                'event_entry_id' => $score->eventEntryId,
                'criterion_id' => $score->criterionId,
                'revision' => $revision,
                'value' => FixedPoint::toStored($score->valueThousandths, FixedPoint::THOUSANDTHS),
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
        }

        foreach (array_chunk($rows, self::CHUNK_SIZE) as $chunk) {
            JudgeScore::query()->upsert($chunk, self::UNIQUE_BY, ['value', 'updated_at']);
        }
    }

    /**
     * @return list<ScoreInputData>
     */
    public function forRevision(int $assignmentId, int $roundId, int $revision): array
    {
        $scores = JudgeScore::query()
            ->where('judge_assignment_id', $assignmentId)
            ->where('round_id', $roundId)
            ->where('revision', $revision)
            ->orderBy('event_entry_id')
            ->orderBy('criterion_id')
            ->get();

        return array_values($scores
            ->map(static fn (JudgeScore $score): ScoreInputData => new ScoreInputData($score->event_entry_id, $score->criterion_id, $score->valueThousandths()))
            ->all());
    }

    /**
     * @param  list<int>  $entryIds
     * @param  list<int>  $criterionIds
     */
    public function countCovering(int $assignmentId, int $roundId, int $revision, array $entryIds, array $criterionIds): int
    {
        return JudgeScore::query()
            ->where('judge_assignment_id', $assignmentId)
            ->where('round_id', $roundId)
            ->where('revision', $revision)
            ->whereIn('event_entry_id', $entryIds)
            ->whereIn('criterion_id', $criterionIds)
            ->count();
    }

    public function copyRevision(int $assignmentId, int $roundId, int $fromRevision, int $toRevision): int
    {
        $source = $this->forRevision($assignmentId, $roundId, $fromRevision);

        $this->upsert($assignmentId, $roundId, $toRevision, $source);

        return count($source);
    }

    public function highestRevision(int $assignmentId, int $roundId): int
    {
        $highest = JudgeScore::query()
            ->where('judge_assignment_id', $assignmentId)
            ->where('round_id', $roundId)
            ->max('revision');

        return is_numeric($highest) ? (int) $highest : 0;
    }

    /**
     * @param  list<int>  $roundIds
     */
    public function existForRounds(array $roundIds): bool
    {
        return $roundIds !== [] && JudgeScore::query()->whereIn('round_id', $roundIds)->exists();
    }
}
