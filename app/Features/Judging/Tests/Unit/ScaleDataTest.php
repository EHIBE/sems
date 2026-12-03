<?php

declare(strict_types=1);

use App\Features\Judging\DTOs\ScaleData;

it('gives every criterion the scale maximum when scores are not out of the weight', function (int $weightHundredths): void {
    expect(new ScaleData(0, 10000, 500)->maximumFor($weightHundredths))->toBe(10000);
})->with([
    'a 40 percent criterion' => [4000],
    'the smallest weight' => [1],
    'a single criterion' => [10000],
]);

it('gives each criterion its own weight as the maximum when scores are out of the weight', function (int $weightHundredths, int $expected): void {
    expect(new ScaleData(0, 100000, 500, true)->maximumFor($weightHundredths))->toBe($expected);
})->with([
    'a 40 percent criterion is scored out of 40' => [4000, 40000],
    'a weight of 33.33' => [3333, 33330],
    'the smallest weight of 0.01' => [1, 10],
    'a single criterion out of 100' => [10000, 100000],
]);
