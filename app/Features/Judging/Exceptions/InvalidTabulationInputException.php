<?php

declare(strict_types=1);

namespace App\Features\Judging\Exceptions;

use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class InvalidTabulationInputException extends ProblemException
{
    public static function noEntries(): self
    {
        return new self('There are no entries to tabulate.', ['rule' => 'no_entries']);
    }

    public static function noCriteria(): self
    {
        return new self('There are no criteria to tabulate.', ['rule' => 'no_criteria']);
    }

    public static function noJudges(): self
    {
        return new self('There are no judge scores to tabulate.', ['rule' => 'no_judges']);
    }

    public static function tooFewJudgesToTrim(int $minimum): self
    {
        return new self("The trimmed mean drops the highest and the lowest judge score, so it needs at least {$minimum} judges.", ['rule' => 'too_few_judges_to_trim', 'minimum' => $minimum]);
    }

    public static function noRounds(): self
    {
        return new self('There are no judged rounds to combine.', ['rule' => 'no_rounds']);
    }

    public static function roundWeightsDoNotTotal(int $total, int $expected): self
    {
        return new self("The weights of the judged rounds total {$total} percent. They must total {$expected} percent before the final ranking can be tabulated. Set them on the rounds.", ['rule' => 'round_weights_do_not_total', 'total' => $total, 'expected' => $expected]);
    }

    public static function duplicateEntry(int $entryId): self
    {
        return new self("Entry {$entryId} appears more than once.", ['rule' => 'duplicate_entry', 'entry_id' => $entryId]);
    }

    public static function duplicateCriterion(int $criterionId): self
    {
        return new self("Criterion {$criterionId} appears more than once.", ['rule' => 'duplicate_criterion', 'criterion_id' => $criterionId]);
    }

    public static function duplicateJudge(int $judgeAssignmentId): self
    {
        return new self("Judge assignment {$judgeAssignmentId} appears more than once.", ['rule' => 'duplicate_judge', 'judge_assignment_id' => $judgeAssignmentId]);
    }

    public static function weightsDoNotTotal(int $totalHundredths, int $expectedHundredths): self
    {
        return new self(
            "The weights total {$totalHundredths} hundredths, expected {$expectedHundredths}.",
            ['rule' => 'weights_do_not_total', 'total' => $totalHundredths, 'expected' => $expectedHundredths],
        );
    }

    public static function invalidWeight(int $criterionId, int $weightHundredths): self
    {
        return new self(
            "Criterion {$criterionId} has the weight {$weightHundredths} hundredths, which is not above zero.",
            ['rule' => 'invalid_weight', 'criterion_id' => $criterionId, 'weight' => $weightHundredths],
        );
    }

    public static function invalidScale(int $scaleMaxThousandths): self
    {
        return new self(
            "The scale maximum {$scaleMaxThousandths} thousandths is not above zero.",
            ['rule' => 'invalid_scale', 'scale_max' => $scaleMaxThousandths],
        );
    }

    public static function missingScore(int $judgeAssignmentId, int $entryId, int $criterionId): self
    {
        return new self(
            "Judge assignment {$judgeAssignmentId} has no score for entry {$entryId} and criterion {$criterionId}.",
            ['rule' => 'missing_score', 'judge_assignment_id' => $judgeAssignmentId, 'entry_id' => $entryId, 'criterion_id' => $criterionId],
        );
    }

    public static function unknownScore(int $judgeAssignmentId, int $entryId, int $criterionId): self
    {
        return new self(
            "Judge assignment {$judgeAssignmentId} has a score for entry {$entryId} and criterion {$criterionId}, which are not part of the tabulation.",
            ['rule' => 'unknown_score', 'judge_assignment_id' => $judgeAssignmentId, 'entry_id' => $entryId, 'criterion_id' => $criterionId],
        );
    }

    public static function scoreOutOfRange(int $judgeAssignmentId, int $entryId, int $criterionId, int $valueThousandths): self
    {
        return new self(
            "Judge assignment {$judgeAssignmentId} scored entry {$entryId} and criterion {$criterionId} with {$valueThousandths} thousandths, which is outside the scale.",
            ['rule' => 'score_out_of_range', 'judge_assignment_id' => $judgeAssignmentId, 'entry_id' => $entryId, 'criterion_id' => $criterionId, 'value' => $valueThousandths],
        );
    }

    public static function tooLarge(): self
    {
        return new self('The scores are too large to tabulate exactly.', ['rule' => 'too_large']);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
