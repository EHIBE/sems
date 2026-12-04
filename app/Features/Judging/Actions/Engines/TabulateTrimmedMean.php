<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions\Engines;

use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\DTOs\TabulationSheet;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;
use App\Features\Judging\Support\TrimmedMeanDrops;

final readonly class TabulateTrimmedMean
{
    public function __construct(
        private TabulateAverage $average,
    ) {}

    public function execute(TabulationInput $input): TabulationResult
    {
        $overall = $this->average->execute($input);

        if ($overall->judgeCount < TrimmedMeanDrops::MINIMUM_JUDGES) {
            throw InvalidTabulationInputException::tooFewJudgesToTrim(TrimmedMeanDrops::MINIMUM_JUDGES);
        }

        $kept = $this->keptSheets($input);
        $trimmed = $this->average->execute(new TabulationInput($input->entryIds, $input->criteria, $kept));

        return new TabulationResult($trimmed->entries, $overall->judgeCount, $trimmed->denominator);
    }

    /**
     * @return list<TabulationSheet> One sheet per kept judge position: for every entry it holds the scores of the judge kept at that position, after the one lowest and the one highest judge total of that entry are dropped
     */
    private function keptSheets(TabulationInput $input): array
    {
        $bySheet = [];

        foreach ($input->sheets as $sheet) {
            $bySheet[$sheet->judgeAssignmentId] = $sheet;
        }

        $totals = $this->judgeTotals($input);
        $values = [];

        foreach ($input->entryIds as $entryId) {
            $keptIds = array_values(array_diff(array_keys($bySheet), TrimmedMeanDrops::of($totals[$entryId])));
            sort($keptIds);

            foreach ($keptIds as $position => $judgeId) {
                $values[$position][$entryId] = $bySheet[$judgeId]->values[$entryId] ?? [];
            }
        }

        return array_map(
            static fn (array $own, int $position): TabulationSheet => new TabulationSheet($position + 1, $own),
            $values,
            array_keys($values),
        );
    }

    /**
     * @return array<int, array<int, int>> The exact weighted total of every judge keyed by entry id, then by judge assignment id
     */
    private function judgeTotals(TabulationInput $input): array
    {
        $totals = [];

        foreach ($input->sheets as $sheet) {
            $own = $this->average->execute(new TabulationInput($input->entryIds, $input->criteria, [$sheet]));

            foreach ($own->entries as $entry) {
                $totals[$entry->entryId][$sheet->judgeAssignmentId] = $entry->numerator;
            }
        }

        return $totals;
    }
}
