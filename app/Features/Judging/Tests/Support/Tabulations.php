<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\DTOs\TabulationCriterion;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\DTOs\TabulationSheet;

final class Tabulations
{
    /**
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $weights  Weight in hundredths keyed by criterion id
     * @param  list<TabulationSheet>  $sheets
     */
    public static function input(array $entryIds, array $weights, int $scaleMaxThousandths, array $sheets): TabulationInput
    {
        $criteria = [];

        foreach ($weights as $criterionId => $weight) {
            $criteria[] = new TabulationCriterion($criterionId, $weight, $scaleMaxThousandths);
        }

        return new TabulationInput($entryIds, $criteria, $sheets);
    }

    /**
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $weights  Weight in hundredths keyed by criterion id, each criterion scored out of its weight
     * @param  list<TabulationSheet>  $sheets
     */
    public static function outOfWeight(array $entryIds, array $weights, array $sheets): TabulationInput
    {
        $criteria = [];

        foreach ($weights as $criterionId => $weight) {
            $criteria[] = new TabulationCriterion($criterionId, $weight, $weight * 10);
        }

        return new TabulationInput($entryIds, $criteria, $sheets);
    }

    /**
     * @param  array<int, array<int, int>>  $values  Thousandths keyed by entry id, then by criterion id
     */
    public static function sheet(int $judgeAssignmentId, array $values): TabulationSheet
    {
        return new TabulationSheet($judgeAssignmentId, $values);
    }

    /**
     * @return array<int, array{rank: int, total: int, tied: bool}>
     */
    public static function summary(TabulationResult $result): array
    {
        $summary = [];

        foreach ($result->entries as $entry) {
            $summary[$entry->entryId] = ['rank' => $entry->rank, 'total' => $entry->totalThousandths, 'tied' => $entry->isTied];
        }

        return $summary;
    }

    /**
     * @return list<int>
     */
    public static function order(TabulationResult $result): array
    {
        return array_map(static fn (TabulatedEntry $entry): int => $entry->entryId, $result->entries);
    }

    /**
     * @param  list<int>  $entryIds
     * @param  array<int, int>  $weights
     * @param  list<TabulationSheet>  $sheets
     */
    public static function reversed(array $entryIds, array $weights, int $scaleMaxThousandths, array $sheets): TabulationInput
    {
        $reversedWeights = [];

        foreach (array_reverse($weights, true) as $criterionId => $weight) {
            $reversedWeights[$criterionId] = $weight;
        }

        $reversedSheets = [];

        foreach (array_reverse($sheets) as $sheet) {
            $values = [];

            foreach (array_reverse($sheet->values, true) as $entryId => $row) {
                $values[$entryId] = array_reverse($row, true);
            }

            $reversedSheets[] = new TabulationSheet($sheet->judgeAssignmentId, $values);
        }

        return self::input(array_reverse($entryIds), $reversedWeights, $scaleMaxThousandths, $reversedSheets);
    }
}
