<?php

declare(strict_types=1);

use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\Actions\Engines\TabulateRankSum;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\DTOs\TabulationSheet;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;
use App\Features\Judging\Tests\Support\Tabulations;
use Tests\Support\Thrown;

const RANK_SUM_CEAT = 1;
const RANK_SUM_BC = 2;
const RANK_SUM_CHS = 3;
const RANK_SUM_CEAS = 4;

/**
 * @param  array<int, list<int>>  $scoresByEntry  One raw score per judge in thousandths, keyed by entry id
 */
function rankSumSheetInput(array $scoresByEntry): TabulationInput
{
    $first = reset($scoresByEntry);
    $judges = $first === false ? 0 : count($first);
    $sheets = [];

    for ($judge = 0; $judge < $judges; $judge++) {
        $values = [];

        foreach ($scoresByEntry as $entryId => $scores) {
            $values[$entryId] = [1 => $scores[$judge]];
        }

        $sheets[] = Tabulations::sheet($judge + 1, $values);
    }

    return Tabulations::input(array_keys($scoresByEntry), [1 => 10000], 100000, $sheets);
}

function rankSumEngine(): TabulateRankSum
{
    return new TabulateRankSum(new TabulateAverage);
}

/**
 * @return array<int, array{rank: int, rank_sum: int|null, tied: bool}>
 */
function rankSumSummary(TabulationInput $input): array
{
    $summary = [];

    foreach (rankSumEngine()->execute($input)->entries as $entry) {
        $summary[$entry->entryId] = ['rank' => $entry->rank, 'rank_sum' => $entry->rankSum, 'tied' => $entry->isTied];
    }

    ksort($summary);

    return $summary;
}

it('reproduces the COA vocal solo sheet', function (): void {
    expect(rankSumSummary(rankSumSheetInput([
        RANK_SUM_CEAT => [77000, 83000, 84000],
        RANK_SUM_BC => [94000, 93000, 89500],
        RANK_SUM_CHS => [83000, 88000, 89000],
        RANK_SUM_CEAS => [73000, 80000, 83000],
    ])))->toBe([
        RANK_SUM_CEAT => ['rank' => 3, 'rank_sum' => 9, 'tied' => false],
        RANK_SUM_BC => ['rank' => 1, 'rank_sum' => 3, 'tied' => false],
        RANK_SUM_CHS => ['rank' => 2, 'rank_sum' => 6, 'tied' => false],
        RANK_SUM_CEAS => ['rank' => 4, 'rank_sum' => 12, 'tied' => false],
    ]);
});

it('breaks an equal rank sum by the higher total as the COA departmental parade sheet does', function (): void {
    expect(rankSumSummary(rankSumSheetInput([
        RANK_SUM_CEAT => [85000, 90000, 92000],
        RANK_SUM_BC => [94000, 89000, 88000],
        RANK_SUM_CHS => [99000, 92000, 78000],
        RANK_SUM_CEAS => [86000, 84000, 87000],
    ])))->toBe([
        RANK_SUM_CEAT => ['rank' => 3, 'rank_sum' => 7, 'tied' => false],
        RANK_SUM_BC => ['rank' => 2, 'rank_sum' => 7, 'tied' => false],
        RANK_SUM_CHS => ['rank' => 1, 'rank_sum' => 6, 'tied' => false],
        RANK_SUM_CEAS => ['rank' => 4, 'rank_sum' => 10, 'tied' => false],
    ]);
});

it('gives a judge tie the same rank and breaks the sum tie by the total as the Marista Superstar sheet does', function (): void {
    expect(rankSumSummary(rankSumSheetInput([
        RANK_SUM_CEAT => [91000, 92000, 90000],
        RANK_SUM_BC => [81000, 90000, 88000],
        RANK_SUM_CHS => [84000, 85000, 85000],
        RANK_SUM_CEAS => [88000, 85500, 85000],
    ])))->toBe([
        RANK_SUM_CEAT => ['rank' => 1, 'rank_sum' => 3, 'tied' => false],
        RANK_SUM_BC => ['rank' => 2, 'rank_sum' => 8, 'tied' => false],
        RANK_SUM_CHS => ['rank' => 4, 'rank_sum' => 10, 'tied' => false],
        RANK_SUM_CEAS => ['rank' => 3, 'rank_sum' => 8, 'tied' => false],
    ]);
});

it('passes a tie on when the rank sum and the total are both equal', function (): void {
    expect(rankSumSummary(rankSumSheetInput([
        RANK_SUM_CEAT => [90000, 80000],
        RANK_SUM_BC => [80000, 90000],
        RANK_SUM_CHS => [70000, 70000],
    ])))->toBe([
        RANK_SUM_CEAT => ['rank' => 1, 'rank_sum' => 3, 'tied' => true],
        RANK_SUM_BC => ['rank' => 1, 'rank_sum' => 3, 'tied' => true],
        RANK_SUM_CHS => ['rank' => 3, 'rank_sum' => 6, 'tied' => false],
    ]);
});

it('ranks by each judge weighted total across several criteria', function (): void {
    $input = Tabulations::input([10, 11], [1 => 6000, 2 => 4000], 10000, [
        Tabulations::sheet(1, [10 => [1 => 10000, 2 => 0], 11 => [1 => 0, 2 => 10000]]),
        Tabulations::sheet(2, [10 => [1 => 9000, 2 => 9000], 11 => [1 => 9000, 2 => 10000]]),
        Tabulations::sheet(3, [10 => [1 => 8000, 2 => 8000], 11 => [1 => 8000, 2 => 9000]]),
    ]);

    $result = rankSumEngine()->execute($input);

    expect(Tabulations::order($result))->toBe([11, 10]);
    expect($result->entries[0]->rankSum)->toBe(4);
    expect($result->entries[1]->rankSum)->toBe(5);
    expect($result->toArray()['entries'][0])->toHaveKey('rank_sum', 4);
});

it('gives the same ranking whatever the input order', function (): void {
    $scores = [
        RANK_SUM_CEAT => [85000, 90000, 92000],
        RANK_SUM_BC => [94000, 89000, 88000],
        RANK_SUM_CHS => [99000, 92000, 78000],
        RANK_SUM_CEAS => [86000, 84000, 87000],
    ];
    $forward = rankSumSheetInput($scores);
    $reversed = new TabulationInput(
        array_reverse($forward->entryIds),
        $forward->criteria,
        $forward->scaleMaxThousandths,
        array_map(static fn (TabulationSheet $sheet): TabulationSheet => new TabulationSheet($sheet->judgeAssignmentId, array_reverse($sheet->values, true)), array_reverse($forward->sheets)),
    );

    expect(rankSumEngine()->execute($reversed)->toArray())->toBe(rankSumEngine()->execute($forward)->toArray());
});

it('refuses an incomplete sheet instead of counting a missing score as zero', function (): void {
    $input = Tabulations::input([10, 11], [1 => 10000], 10000, [
        Tabulations::sheet(1, [10 => [1 => 9000], 11 => [1 => 8000]]),
        Tabulations::sheet(2, [10 => [1 => 9000]]),
    ]);

    $exception = Thrown::by(fn (): TabulationResult => rankSumEngine()->execute($input), InvalidTabulationInputException::class);

    expect($exception->problemExtensions())->toBe(['rule' => 'missing_score', 'judge_assignment_id' => 2, 'entry_id' => 11, 'criterion_id' => 1]);
});
