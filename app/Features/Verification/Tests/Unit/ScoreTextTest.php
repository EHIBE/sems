<?php

declare(strict_types=1);

use App\Features\Verification\Support\ScoreText;

it('writes integer thousandths with three decimals', function (?int $thousandths, string $text): void {
    expect(ScoreText::fromThousandths($thousandths))->toBe($text);
})->with([
    'null' => [null, '-'],
    'zero' => [0, '0.000'],
    'one thousandth' => [1, '0.001'],
    'whole number' => [78000, '78.000'],
    'fraction' => [71500, '71.500'],
    'largest value' => [99999999, '99999.999'],
]);

it('reads text into integer thousandths without float drift', function (string $text, ?int $thousandths): void {
    expect(ScoreText::toThousandths($text))->toBe($thousandths);
})->with([
    'whole' => ['12', 12000],
    'one decimal' => ['71.5', 71500],
    'two decimals' => ['9.25', 9250],
    'three decimals' => ['0.001', 1],
    'float trap' => ['0.29', 290],
    'surrounding space' => [' 7.5 ', 7500],
    'largest' => ['99999.999', 99999999],
    'too many decimals' => ['1.2345', null],
    'too many digits' => ['100000', null],
    'negative' => ['-1', null],
    'comma' => ['1,5', null],
    'letters' => ['abc', null],
    'empty' => ['', null],
    'trailing dot' => ['5.', null],
]);
