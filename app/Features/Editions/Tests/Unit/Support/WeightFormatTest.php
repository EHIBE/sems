<?php

declare(strict_types=1);

use App\Features\Editions\Support\WeightFormat;

it('reads a weight with at most two decimals as integer hundredths', function (mixed $value, ?int $hundredths): void {
    expect(WeightFormat::parse($value))->toBe($hundredths);
})->with([
    'a whole number' => ['25', 2500],
    'one decimal' => ['25.5', 2550],
    'two decimals' => ['33.33', 3333],
    'trailing zeros' => ['12.500', 1250],
    'an integer' => [40, 4000],
    'a float from the form' => [33.33, 3333],
    'the smallest weight' => ['0.01', 1],
    'three decimals' => ['25.255', null],
    'a negative number' => ['-1', null],
    'text' => ['abc', null],
    'nothing' => [null, null],
]);

it('writes integer hundredths as a decimal with two places and reads them back', function (): void {
    expect(WeightFormat::toDecimal(5))->toBe('0.05')
        ->and(WeightFormat::toDecimal(10000))->toBe('100.00')
        ->and(WeightFormat::fromDecimal('25.00'))->toBe(2500)
        ->and(WeightFormat::fromDecimal('0.5'))->toBe(50);
});
