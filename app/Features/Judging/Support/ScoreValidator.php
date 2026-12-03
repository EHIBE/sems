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

        $criteria = [];

        foreach ($setup->criteria as $criterion) {
            $criteria[$criterion->id] = $criterion;
        }

        $errors = [];
        $seen = [];

        foreach ($scores as $index => $score) {
            $errors = [...$errors, ...$this->errorsOf($index, $score, $scale, $entryIds, $criteria, $seen)];
            $seen[$score->eventEntryId.':'.$score->criterionId] = true;
        }

        if ($errors !== []) {
            throw InvalidScoresException::withErrors($errors);
        }
    }

    /**
     * @param  list<int>  $entryIds
     * @param  array<int, CriterionData>  $criteria
     * @param  array<string, true>  $seen
     * @return array<string, list<string>>
     */
    private function errorsOf(int $index, ScoreInputData $score, ScaleData $scale, array $entryIds, array $criteria, array $seen): array
    {
        $errors = [];

        if (! in_array($score->eventEntryId, $entryIds, true)) {
            $errors["scores.{$index}.event_entry_id"] = ['This entry is not part of the round.'];
        }

        $criterion = $criteria[$score->criterionId] ?? null;

        if (! $criterion instanceof CriterionData) {
            $errors["scores.{$index}.criterion_id"] = ['This criterion is not part of the event.'];
        }

        if (isset($seen[$score->eventEntryId.':'.$score->criterionId])) {
            $errors["scores.{$index}.criterion_id"] = ['This entry and criterion appear more than once.'];
        }

        $valueErrors = $criterion instanceof CriterionData ? $this->valueErrors($score->valueThousandths, $scale, $criterion) : [];

        return $valueErrors === [] ? $errors : [...$errors, "scores.{$index}.value" => $valueErrors];
    }

    /**
     * @return list<string>
     */
    private function valueErrors(int $value, ScaleData $scale, CriterionData $criterion): array
    {
        $maximum = $scale->maximumFor($criterion->weightHundredths);

        if ($scale->isScoredOutOfWeight && $value > $maximum) {
            return ['The highest score for '.$criterion->name.' is '.FixedPoint::toText($maximum, FixedPoint::THOUSANDTHS).'.'];
        }

        if (! $scale->contains($value, $criterion->weightHundredths)) {
            return ['The value must be from '.FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).' to '.FixedPoint::toText($maximum, FixedPoint::THOUSANDTHS).'.'];
        }

        if (! $scale->isOnStep($value)) {
            return ['The value must be a multiple of '.FixedPoint::toText($scale->stepThousandths, FixedPoint::THOUSANDTHS).' counted from '.FixedPoint::toText($scale->minThousandths, FixedPoint::THOUSANDTHS).'.'];
        }

        return [];
    }
}
