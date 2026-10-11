<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions\Engines;

use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\DTOs\TabulationCriterion;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\DTOs\TabulationSheet;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;

final readonly class TabulateAverage
{
    public const int WEIGHT_TOTAL_HUNDREDTHS = 10000;

    public const int MAX_JUDGES = 1000;

    public const int MAX_SCALE_THOUSANDTHS = 99999999;

    private const int PERCENT_SCALE = 100;

    private const int DISPLAY_SCALE = 1000;

    public function execute(TabulationInput $input): TabulationResult
    {
        $this->guardEntries($input->entryIds);
        $this->guardCriteria($input->criteria);
        $this->guardScale($input->scaleMaxThousandths);
        $this->guardSheets($input);

        $judgeCount = count($input->sheets);
        $denominator = $judgeCount * $input->scaleMaxThousandths * self::PERCENT_SCALE;

        return new TabulationResult(
            $this->ranked($this->numerators($input), $denominator),
            $judgeCount,
            $denominator,
        );
    }

    /**
     * @param  list<int>  $entryIds
     */
    private function guardEntries(array $entryIds): void
    {
        if ($entryIds === []) {
            throw InvalidTabulationInputException::noEntries();
        }

        $seen = [];

        foreach ($entryIds as $entryId) {
            if (isset($seen[$entryId])) {
                throw InvalidTabulationInputException::duplicateEntry($entryId);
            }

            $seen[$entryId] = true;
        }
    }

    /**
     * @param  list<TabulationCriterion>  $criteria
     */
    private function guardCriteria(array $criteria): void
    {
        if ($criteria === []) {
            throw InvalidTabulationInputException::noCriteria();
        }

        $seen = [];
        $total = 0;

        foreach ($criteria as $criterion) {
            if (isset($seen[$criterion->criterionId])) {
                throw InvalidTabulationInputException::duplicateCriterion($criterion->criterionId);
            }

            if ($criterion->weightHundredths < 1 || $criterion->weightHundredths > self::WEIGHT_TOTAL_HUNDREDTHS) {
                throw InvalidTabulationInputException::invalidWeight($criterion->criterionId, $criterion->weightHundredths);
            }

            $seen[$criterion->criterionId] = true;
            $total += $criterion->weightHundredths;
        }

        if ($total !== self::WEIGHT_TOTAL_HUNDREDTHS) {
            throw InvalidTabulationInputException::weightsDoNotTotal($total, self::WEIGHT_TOTAL_HUNDREDTHS);
        }
    }

    private function guardScale(int $scaleMaxThousandths): void
    {
        if ($scaleMaxThousandths < 1 || $scaleMaxThousandths > self::MAX_SCALE_THOUSANDTHS) {
            throw InvalidTabulationInputException::invalidScale($scaleMaxThousandths);
        }
    }

    private function guardSheets(TabulationInput $input): void
    {
        if ($input->sheets === []) {
            throw InvalidTabulationInputException::noJudges();
        }

        if (count($input->sheets) > self::MAX_JUDGES) {
            throw InvalidTabulationInputException::tooLarge();
        }

        $seen = [];

        foreach ($input->sheets as $sheet) {
            if (isset($seen[$sheet->judgeAssignmentId])) {
                throw InvalidTabulationInputException::duplicateJudge($sheet->judgeAssignmentId);
            }

            $seen[$sheet->judgeAssignmentId] = true;

            $this->guardSheet($sheet, $input);
        }
    }

    private function guardSheet(TabulationSheet $sheet, TabulationInput $input): void
    {
        $this->guardKnownScores($sheet, array_flip($input->entryIds), $this->criterionIds($input->criteria));

        foreach ($input->entryIds as $entryId) {
            $this->guardEntryScores($sheet, $entryId, $input);
        }
    }

    /**
     * @param  array<int, int>  $knownEntries
     * @param  array<int, int>  $knownCriteria
     */
    private function guardKnownScores(TabulationSheet $sheet, array $knownEntries, array $knownCriteria): void
    {
        foreach ($sheet->values as $entryId => $row) {
            $this->guardKnownRow($sheet->judgeAssignmentId, $entryId, $row, isset($knownEntries[$entryId]), $knownCriteria);
        }
    }

    /**
     * @param  array<int, int>  $row
     * @param  array<int, int>  $knownCriteria
     */
    private function guardKnownRow(int $judgeAssignmentId, int $entryId, array $row, bool $isKnownEntry, array $knownCriteria): void
    {
        foreach (array_keys($row) as $criterionId) {
            if (! $isKnownEntry || ! isset($knownCriteria[$criterionId])) {
                throw InvalidTabulationInputException::unknownScore($judgeAssignmentId, $entryId, $criterionId);
            }
        }
    }

    private function guardEntryScores(TabulationSheet $sheet, int $entryId, TabulationInput $input): void
    {
        foreach ($input->criteria as $criterion) {
            $value = $sheet->values[$entryId][$criterion->criterionId] ?? null;

            if ($value === null) {
                throw InvalidTabulationInputException::missingScore($sheet->judgeAssignmentId, $entryId, $criterion->criterionId);
            }

            if ($value < 0 || $value > $input->scaleMaxThousandths) {
                throw InvalidTabulationInputException::scoreOutOfRange($sheet->judgeAssignmentId, $entryId, $criterion->criterionId, $value);
            }
        }
    }

    /**
     * @param  list<TabulationCriterion>  $criteria
     * @return array<int, int>
     */
    private function criterionIds(array $criteria): array
    {
        $ids = [];

        foreach ($criteria as $criterion) {
            $ids[$criterion->criterionId] = $criterion->criterionId;
        }

        return $ids;
    }

    /**
     * @return array<int, int> Exact weighted numerator keyed by entry id: the sum over criteria of the weight (hundredths) times the sum over judges of the value (thousandths)
     */
    private function numerators(TabulationInput $input): array
    {
        $numerators = [];

        foreach ($input->entryIds as $entryId) {
            $numerators[$entryId] = $this->numerator($entryId, $input);
        }

        return $numerators;
    }

    private function numerator(int $entryId, TabulationInput $input): int
    {
        $numerator = 0;

        foreach ($input->criteria as $criterion) {
            $numerator += $criterion->weightHundredths * $this->judgeSum($entryId, $criterion->criterionId, $input->sheets);
        }

        return $numerator;
    }

    /**
     * @param  list<TabulationSheet>  $sheets
     */
    private function judgeSum(int $entryId, int $criterionId, array $sheets): int
    {
        $sum = 0;

        foreach ($sheets as $sheet) {
            $sum += $sheet->values[$entryId][$criterionId] ?? 0;
        }

        return $sum;
    }

    /**
     * @param  array<int, int>  $numerators
     * @return list<TabulatedEntry>
     */
    private function ranked(array $numerators, int $denominator): array
    {
        $entryIds = array_keys($numerators);

        usort(
            $entryIds,
            static fn (int $left, int $right): int => [$numerators[$right], $left] <=> [$numerators[$left], $right],
        );

        $ranks = [];
        $previous = null;
        $rank = 0;

        foreach ($entryIds as $position => $entryId) {
            if ($numerators[$entryId] !== $previous) {
                $rank = $position + 1;
                $previous = $numerators[$entryId];
            }

            $ranks[$entryId] = $rank;
        }

        $sizes = array_count_values($ranks);

        return array_map(
            fn (int $entryId): TabulatedEntry => new TabulatedEntry(
                entryId: $entryId,
                numerator: $numerators[$entryId],
                totalThousandths: $this->displayed($numerators[$entryId], $denominator),
                rank: $ranks[$entryId],
                isTied: $sizes[$ranks[$entryId]] > 1,
            ),
            $entryIds,
        );
    }

    private function displayed(int $numerator, int $denominator): int
    {
        return intdiv(2 * self::DISPLAY_SCALE * $numerator + $denominator, 2 * $denominator);
    }
}
