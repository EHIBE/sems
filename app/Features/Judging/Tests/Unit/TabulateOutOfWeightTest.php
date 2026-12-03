<?php

declare(strict_types=1);

use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\Actions\Engines\TabulateRankSum;
use App\Features\Judging\Exceptions\InvalidTabulationInputException;
use App\Features\Judging\Tests\Support\Tabulations;
use Tests\Support\Thrown;

const OUT_OF_WEIGHT_CRITERIA = [1 => 4000, 2 => 3500, 3 => 2500];

/**
 * @param  array<int, int>  $row  Thousandths on a 0 to 10 scale keyed by criterion id
 * @return array<int, int> The same scores out of each criterion weight
 */
function outOfWeightValues(array $row): array
{
    $values = [];

    foreach ($row as $criterionId => $value) {
        $values[$criterionId] = intdiv($value * OUT_OF_WEIGHT_CRITERIA[$criterionId], 1000);
    }

    return $values;
}

it('sums the scores out of the weight into a total out of 100', function (): void {
    $input = Tabulations::outOfWeight([31], OUT_OF_WEIGHT_CRITERIA, [
        Tabulations::sheet(7, [31 => [1 => 34000, 2 => 28000, 3 => 20000]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([31 => ['rank' => 1, 'total' => 82000, 'tied' => false]]);
});

it('takes the mean of three judges out of the weight', function (): void {
    $input = Tabulations::outOfWeight([31], OUT_OF_WEIGHT_CRITERIA, [
        Tabulations::sheet(1, [31 => [1 => 34000, 2 => 28000, 3 => 20000]]),
        Tabulations::sheet(2, [31 => [1 => 30000, 2 => 30000, 3 => 22000]]),
        Tabulations::sheet(3, [31 => [1 => 38000, 2 => 26000, 3 => 18000]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([31 => ['rank' => 1, 'total' => 82000, 'tied' => false]]);
});

it('gives the same totals and ranks as the 0 to 10 scale for proportional scores (EX-L, 40/35/25)', function (string $engine): void {
    $tenScale = [
        1 => [31 => [1 => 8500, 2 => 8000, 3 => 8000], 32 => [1 => 9000, 2 => 7000, 3 => 6000], 33 => [1 => 7500, 2 => 9000, 3 => 9500]],
        2 => [31 => [1 => 9000, 2 => 7500, 3 => 8500], 32 => [1 => 8500, 2 => 8500, 3 => 7000], 33 => [1 => 6000, 2 => 9500, 3 => 10000]],
    ];
    $offSheets = [];
    $onSheets = [];

    foreach ($tenScale as $judge => $rows) {
        $offSheets[] = Tabulations::sheet($judge, $rows);
        $onSheets[] = Tabulations::sheet($judge, array_map(outOfWeightValues(...), $rows));
    }

    $tabulator = $engine === 'average' ? new TabulateAverage : new TabulateRankSum(new TabulateAverage);
    $off = Tabulations::summary($tabulator->execute(Tabulations::input([31, 32, 33], OUT_OF_WEIGHT_CRITERIA, 10000, $offSheets)));
    $on = Tabulations::summary($tabulator->execute(Tabulations::outOfWeight([31, 32, 33], OUT_OF_WEIGHT_CRITERIA, $onSheets)));

    expect($on)->toBe($off);
    expect($off[31]['total'])->toBe(82750);
})->with(['average', 'rank_sum']);

it('accepts 0 and the weight itself as the bounds of each criterion', function (): void {
    $input = Tabulations::outOfWeight([31, 32], OUT_OF_WEIGHT_CRITERIA, [
        Tabulations::sheet(1, [31 => [1 => 40000, 2 => 35000, 3 => 25000], 32 => [1 => 0, 2 => 0, 3 => 0]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([
        31 => ['rank' => 1, 'total' => 100000, 'tied' => false],
        32 => ['rank' => 2, 'total' => 0, 'tied' => false],
    ]);
});

it('scores a criterion of weight 0.01 out of 0.01', function (): void {
    $input = Tabulations::outOfWeight([31], [1 => 1, 2 => 9999], [
        Tabulations::sheet(1, [31 => [1 => 10, 2 => 50000]]),
    ]);

    expect(Tabulations::summary(new TabulateAverage()->execute($input)))->toBe([31 => ['rank' => 1, 'total' => 50010, 'tied' => false]]);
});

it('refuses a score above the weight of its criterion', function (): void {
    $input = Tabulations::outOfWeight([31], OUT_OF_WEIGHT_CRITERIA, [
        Tabulations::sheet(1, [31 => [1 => 34000, 2 => 28000, 3 => 25001]]),
    ]);

    $error = Thrown::by(static fn (): mixed => new TabulateAverage()->execute($input), InvalidTabulationInputException::class);

    expect($error->getMessage())->toContain('outside the scale');
});

it('keeps the numerator and the denominator of a shared scale maximum', function (): void {
    $input = Tabulations::outOfWeight([31], [1 => 5000, 2 => 5000], [
        Tabulations::sheet(1, [31 => [1 => 40000, 2 => 30000]]),
    ]);

    $result = new TabulateAverage()->execute($input);

    expect($result->denominator)->toBe(5000000);
    expect($result->entries[0]->numerator)->toBe(5000 * 70000);
    expect($result->entries[0]->totalThousandths)->toBe(70000);
});
