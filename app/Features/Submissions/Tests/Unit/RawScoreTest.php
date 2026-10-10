<?php

declare(strict_types=1);

use App\Features\Submissions\Support\RawScore;

it('turns an input number into integer thousandths without float drift', function (int|float|string $input, int $expected): void {
    expect(RawScore::fromInput($input))->toBe($expected);
})->with([
    'whole integer' => [78, 78000],
    'half point' => [71.5, 71500],
    'one thousandth' => [0.001, 1],
    'float that cannot be held exactly' => [0.29, 290],
    'three decimals' => [1234.567, 1234567],
    'string with one decimal' => ['71.5', 71500],
    'string whole' => ['12', 12000],
    'string with three decimals' => ['0.125', 125],
    'zero' => [0, 0],
    'largest value' => [99999.999, 99999999],
]);

it('refuses every input that is not a plain non-negative decimal with at most three decimals instead of reading it as zero', function (int|float|string $input): void {
    expect(RawScore::fromInput($input))->toBeNull();
})->with([
    'leading dot' => ['.5'],
    'leading plus' => ['+5'],
    'trailing dot' => ['5.'],
    'negative string' => ['-1'],
    'negative integer' => [-1],
    'negative float' => [-0.5],
    'four decimals' => ['1.2345'],
    'four decimals as float' => [1.2345],
    'exponent' => ['1e3'],
    'text' => ['abc'],
    'empty' => [''],
    'blank' => [' '],
    'padded' => [' 5'],
    'trailing newline' => ["5\n"],
    'comma decimal' => ['5,5'],
    'above the column' => ['100000'],
    'above the column as integer' => [100000],
    'float in exponent notation' => [1.0e25],
]);

it('accepts exactly what the request rule accepts', function (string $input, bool $valid): void {
    expect(preg_match(RawScore::INPUT_PATTERN, $input) === 1)->toBe($valid)
        ->and(RawScore::fromInput($input) !== null)->toBe($valid);
})->with([
    'whole' => ['78', true],
    'one decimal' => ['71.5', true],
    'three decimals' => ['99999.999', true],
    'leading zero' => ['0.5', true],
    'leading dot' => ['.5', false],
    'trailing dot' => ['5.', false],
    'plus' => ['+5', false],
    'four decimals' => ['0.0001', false],
    'six digits' => ['100000', false],
]);

it('reads a stored decimal into thousandths', function (?string $stored, ?int $expected): void {
    expect(RawScore::fromStored($stored))->toBe($expected);
})->with([
    'three decimals' => ['78.000', 78000],
    'short fraction' => ['71.5', 71500],
    'no fraction' => ['5', 5000],
    'leading zeros' => ['0.050', 50],
    'null' => [null, null],
    'not a number' => ['abc', null],
    'negative is refused' => ['-1.000', null],
]);

it('writes thousandths back as a fixed three decimal string', function (?int $thousandths, ?string $expected): void {
    expect(RawScore::toStored($thousandths))->toBe($expected);
})->with([
    'whole' => [78000, '78.000'],
    'fraction' => [71500, '71.500'],
    'one thousandth' => [1, '0.001'],
    'null' => [null, null],
]);

it('shows a whole score as an integer and a fraction as a number', function (?int $thousandths, int|float|null $expected): void {
    expect(RawScore::toNumber($thousandths))->toBe($expected);
})->with([
    'whole' => [78000, 78],
    'fraction' => [71500, 71.5],
    'null' => [null, null],
]);

it('round trips every value through storage', function (int $thousandths): void {
    expect(RawScore::fromStored(RawScore::toStored($thousandths)))->toBe($thousandths);
})->with([0, 1, 999, 1000, 1500, 78000, 99999999]);
