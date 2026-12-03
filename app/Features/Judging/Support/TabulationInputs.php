<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\DTOs\TabulationCriterion;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationSheet;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\JudgeScore;

final readonly class TabulationInputs
{
    /**
     * @param  list<int>  $entryIds
     */
    public function load(JudgingSetupData $setup, JudgeMethod $method, int $roundId, array $entryIds, ProgressSnapshot $progress): LoadedTabulation
    {
        $scale = $setup->scale ?? new ScaleData(0, 0, 1);
        $revisions = $progress->lockedRevisions();
        ksort($revisions);

        $values = $this->values($roundId, $revisions);
        $entries = $entryIds;
        sort($entries);

        $criteria = $setup->criteria;
        usort($criteria, static fn (CriterionData $left, CriterionData $right): int => $left->id <=> $right->id);

        $sheets = [];
        $judges = [];

        foreach ($revisions as $assignmentId => $revision) {
            $sheet = $values[$assignmentId] ?? [];
            $sheets[] = new TabulationSheet($assignmentId, $sheet);
            $judges[] = ['assignment' => $assignmentId, 'revision' => $revision, 'values' => $this->flatten($sheet)];
        }

        $input = new TabulationInput(
            $entries,
            array_map(static fn (CriterionData $criterion): TabulationCriterion => new TabulationCriterion($criterion->id, $criterion->weightHundredths, $scale->maximumFor($criterion->weightHundredths)), $criteria),
            $sheets,
        );

        $canonical = [
            'method' => $method->value,
            'scale_max' => $scale->maxThousandths,
            'criteria' => array_map(static fn (CriterionData $criterion): array => [$criterion->id, $criterion->weightHundredths], $criteria),
            'entries' => $entries,
            'judges' => $judges,
            ...($scale->isScoredOutOfWeight ? ['score_out_of_weight' => true] : []),
        ];

        return new LoadedTabulation($input, hash('sha256', json_encode($canonical, JSON_THROW_ON_ERROR)));
    }

    /**
     * @param  array<int, int>  $revisions  Locked revision keyed by assignment id
     * @return array<int, array<int, array<int, int>>> Thousandths keyed by assignment id, entry id and criterion id
     */
    private function values(int $roundId, array $revisions): array
    {
        if ($revisions === []) {
            return [];
        }

        $scores = JudgeScore::query()
            ->where('round_id', $roundId)
            ->whereIn('judge_assignment_id', array_keys($revisions))
            ->get(['id', 'judge_assignment_id', 'round_id', 'event_entry_id', 'criterion_id', 'revision', 'value']);

        $values = [];

        foreach ($scores as $score) {
            if (($revisions[$score->judge_assignment_id] ?? null) === $score->revision) {
                $values[$score->judge_assignment_id][$score->event_entry_id][$score->criterion_id] = $score->valueThousandths();
            }
        }

        return $values;
    }

    /**
     * @param  array<int, array<int, int>>  $sheet
     * @return list<array{0: int, 1: int, 2: int}>
     */
    private function flatten(array $sheet): array
    {
        ksort($sheet);
        $cells = [];

        foreach ($sheet as $entryId => $row) {
            ksort($row);

            foreach ($row as $criterionId => $value) {
                $cells[] = [$entryId, $criterionId, $value];
            }
        }

        return $cells;
    }
}
