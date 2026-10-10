<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Requests;

use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\ScoreValidator;
use Closure;

final class SaveJudgeScoresRequest extends JudgeRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'revision' => ['required', 'integer', 'min:1', 'max:65535'],
            'scores' => ['required', 'array', 'min:1', 'max:'.ScoreValidator::MAX_SCORES],
            'scores.*' => ['array'],
            'scores.*.event_entry_id' => ['required', 'integer', 'min:1'],
            'scores.*.criterion_id' => ['required', 'integer', 'min:1'],
            'scores.*.value' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                if ($this->thousandths($value) === null) {
                    $fail('The value must be a number from 0 with at most three decimals.');
                }
            }],
        ];
    }

    public function toData(int $roundId): SaveScoresData
    {
        $revision = $this->validated('revision');
        $rows = $this->validated('scores');
        $scores = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $scores[] = $this->score($row);
        }

        return new SaveScoresData($this->context(), $roundId, is_numeric($revision) ? (int) $revision : 0, $scores);
    }

    private function score(mixed $row): ScoreInputData
    {
        $row = is_array($row) ? $row : [];
        $entryId = $row['event_entry_id'] ?? null;
        $criterionId = $row['criterion_id'] ?? null;

        return new ScoreInputData(
            is_numeric($entryId) ? (int) $entryId : 0,
            is_numeric($criterionId) ? (int) $criterionId : 0,
            $this->thousandths($row['value'] ?? null) ?? 0,
        );
    }

    private function thousandths(mixed $value): ?int
    {
        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            return null;
        }

        return FixedPoint::parse((string) $value, FixedPoint::THOUSANDTHS);
    }
}
