<?php

declare(strict_types=1);

use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\Actions\Engines\TabulateTrimmedMean;
use App\Features\Judging\DTOs\TabulationInput;
use App\Features\Judging\DTOs\TabulationResult;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;
use App\Features\Judging\Support\TrimmedMeanDrops;
use App\Features\Judging\Tests\Support\Tabulations;

/**
 * @param  array<int, list<int>>  $scoresByEntry  One total per judge in thousandths, keyed by entry id
 */
function trimmedInput(array $scoresByEntry): TabulationInput
{
    $judges = count(array_values($scoresByEntry)[0] ?? []);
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

it('drops one highest and one lowest judge total per entry and averages the rest', function (): void {
    $result = new TabulateTrimmedMean(new TabulateAverage)->execute(trimmedInput([
        1 => [90000, 80000, 70000, 60000],
        2 => [90000, 90000, 50000, 50000],
        3 => [80000, 70000, 70000, 60000],
    ]));

    expect(Tabulations::summary($result))->toBe([
        1 => ['rank' => 1, 'total' => 75000, 'tied' => false],
        2 => ['rank' => 2, 'total' => 70000, 'tied' => true],
        3 => ['rank' => 2, 'total' => 70000, 'tied' => true],
    ]);
    expect($result->judgeCount)->toBe(4);
});

it('drops each entry by its own judges', function (): void {
    $result = new TabulateTrimmedMean(new TabulateAverage)->execute(trimmedInput([
        1 => [100000, 10000, 50000],
        2 => [10000, 100000, 60000],
    ]));

    expect(Tabulations::summary($result))->toBe([
        2 => ['rank' => 1, 'total' => 60000, 'tied' => false],
        1 => ['rank' => 2, 'total' => 50000, 'tied' => false],
    ]);
});

it('refuses fewer than three judges', function (): void {
    expect(fn (): TabulationResult => new TabulateTrimmedMean(new TabulateAverage)->execute(trimmedInput([1 => [90000, 80000]])))
        ->toThrow(InvalidTabulationInputException::class, 'at least 3 judges');
});

it('drops exactly one of equal extremes, the lowest judge id first', function (): void {
    expect(TrimmedMeanDrops::of([7 => 5, 3 => 5, 9 => 5]))->toBe([3, 9]);
    expect(TrimmedMeanDrops::of([1 => 9, 2 => 1, 3 => 5]))->toBe([2, 1]);
    expect(TrimmedMeanDrops::of([1 => 9, 2 => 1]))->toBe([]);
});
