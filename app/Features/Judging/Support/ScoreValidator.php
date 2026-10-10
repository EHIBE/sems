<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;

final readonly class ScoreValidator
{
    public const int MAX_SCORES = 500;

    /**
     * @param  list<ScoreInputData>  $scores
     * @param  list<int>  $entryIds
     */
    public function validate(array $scores, JudgingSetupData $setup, array $entryIds): void
    {
        $scale = $setup->scale ?? throw InvalidJudgingActionException::roundNotReady();

        if ($scores === []) {
            throw InvalidScoresException::forField('scores', 'Send at least one score.');
        }

        if (count($scores) > self::MAX_SCORES) {
            throw InvalidScoresException::forField('scores', 'Send at most '.self::MAX_SCORES.' scores at a time.');
        }

        $criterionIds = array_map(static fn (CriterionData $criterion): int => $criterion->id, $setup->criteria);
        $errors = [];
        $seen = [];

        foreach ($scores as $index => $score) {
            $errors = [...$errors, ...$this->errorsOf($index, $score, $scale, $entryIds, $criterionIds, $seen)];
            $seen[$score->eventEntryId.':'.$score->criterionId] = true;
        }

        if ($errors !== []) {
            throw InvalidScoresException::withErrors($errors);
        }
    }

    /**
     * @param  list<int>  $entryIds
     * @param  list<int>  $criterionIds
     * @param  array<string, true>  $seen
     * @return array<string, list<string>>
     */
    private function errorsOf(int $index, ScoreInputData $score, ScaleData $scale, array $entryIds, array $criterionIds, array $seen): array
    {
        $errors = [];

        if (! in_array($score->eventEntryId, $entryIds, true)) {
            $errors["scores.{$index}.event_entry_id"] = ['This entry is not part of the round.'];
        }

        if (! in_array($score->criterionId, $criterionIds, true)) {
            $errors["scores.{$index}.criterion_id"] = ['This criterion is not part of the event.'];
        }

        if (isset($seen[$score->eventEntryId.':'.$score->criterionId])) {
            $errors["scores.{$index}.criterion_id"] = ['This entry and criterion appear more than once.'];
        }

        $valueErrors = $this->valueErrors($score->valueThousandths, $scale);

        return $valueErrors === [] ? $errors : [...$errors, "scores.{$index}.value" => $valueErrors];
    }

    /**
     * @return list<string>
     */
    private function valueErrors(int $value, ScaleData $scale): array
    {
        if (! $scale->contains($value)) {
            return ['The value must be from '.FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).' to '.FixedPoint::toText($scale->maxThousandths, FixedPoint::THOUSANDTHS).'.'];
        }

        if (! $scale->isOnStep($value)) {
            return ['The value must be a multiple of '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS).' counted from '.FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).'.'];
        }

        return [];
    }
}
