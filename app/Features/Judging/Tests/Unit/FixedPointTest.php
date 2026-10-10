<?php

declare(strict_types=1);

use App\Features\Judging\Support\FixedPoint;

it('parses a plain decimal into fixed point', function (string $input, int $decimals, ?int $expected): void {
    expect(FixedPoint::parse($input, $decimals))->toBe($expected);
})->with([
    'a whole number in thousandths' => ['9', 3, 9000],
    'one decimal' => ['8.5', 3, 8500],
    'three decimals' => ['8.125', 3, 8125],
    'padding blanks' => ['  7.5  ', 3, 7500],
    'zero' => ['0', 3, 0],
    'two decimals in hundredths' => ['12.25', 2, 1225],
    'four decimals are refused' => ['8.1234', 3, null],
    'three decimals are refused in hundredths' => ['8.125', 2, null],
    'a negative number' => ['-1', 3, null],
    'a sign' => ['+1', 3, null],
    'an exponent' => ['1e3', 3, null],
    'a comma' => ['8,5', 3, null],
    'words' => ['abc', 3, null],
    'empty' => ['', 3, null],
    'a trailing dot' => ['8.', 3, null],
    'a leading dot' => ['.5', 3, null],
    'ten digits' => ['1234567890', 3, null],
]);

it('reads a stored decimal whatever the number of decimals the engine returns', function (?string $stored, int $decimals, ?int $expected): void {
    expect(FixedPoint::fromStored($stored, $decimals))->toBe($expected);
})->with([
    'mysql style' => ['8.500', 3, 8500],
    'sqlite style whole' => ['9', 3, 9000],
    'sqlite style one decimal' => ['7.5', 3, 7500],
    'hundredths' => ['30.00', 2, 3000],
    'more decimals than needed' => ['8.50000', 3, 8500],
    'null' => [null, 3, null],
    'garbage' => ['x', 3, null],
]);

it('writes fixed point as a stored decimal and as a short text', function (int $value, int $decimals, string $stored, string $text): void {
    expect(FixedPoint::toStored($value, $decimals))->toBe($stored);
    expect(FixedPoint::toText($value, $decimals))->toBe($text);
})->with([
    'whole' => [9000, 3, '9.000', '9'],
    'half' => [8500, 3, '8.500', '8.5'],
    'a thousandth' => [1, 3, '0.001', '0.001'],
    'zero' => [0, 3, '0.000', '0'],
    'ten' => [10000, 3, '10.000', '10'],
    'hundredths' => [3000, 2, '30.00', '30'],
    'weight with cents' => [10001, 2, '100.01', '100.01'],
]);

it('writes a number that json shows as an integer when it is whole', function (): void {
    expect(FixedPoint::toNumber(9000, 3))->toBe(9);
    expect(FixedPoint::toNumber(8500, 3))->toBe(8.5);
    expect(FixedPoint::toNumber(3000, 2))->toBe(30);
    expect(FixedPoint::toNumber(1225, 2))->toBe(12.25);
});

it('refuses a number of decimals it does not know', function (): void {
    expect(fn (): ?int => FixedPoint::parse('1', 4))->toThrow(InvalidArgumentException::class);
});

it('round trips every value of a scale of ten in thousandths', function (): void {
    for ($value = 0; $value <= 10000; $value += 125) {
        expect(FixedPoint::fromStored(FixedPoint::toStored($value, 3), 3))->toBe($value);
        expect(FixedPoint::parse(FixedPoint::toText($value, 3), 3))->toBe($value);
    }
});
