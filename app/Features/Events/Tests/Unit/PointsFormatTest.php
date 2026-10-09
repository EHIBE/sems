<?php

declare(strict_types=1);

use App\Features\Events\Support\PointsFormat;

it('converts integer tenths to a decimal string with one decimal', function (int $tenths, string $decimal): void {
    expect(PointsFormat::toDecimal($tenths))->toBe($decimal);
})->with([
    'zero' => [0, '0.0'],
    'one tenth' => [1, '0.1'],
    'whole points' => [100, '10.0'],
    'half point' => [75, '7.5'],
    'largest column value' => [999999, '99999.9'],
]);

it('converts a stored decimal string to integer tenths', function (string $decimal, int $tenths): void {
    expect(PointsFormat::fromDecimal($decimal))->toBe($tenths);
})->with([
    'with one decimal' => ['10.5', 105],
    'with a zero decimal' => ['8.0', 80],
    'without decimals' => ['7', 70],
    'with trailing zeros' => ['7.50', 75],
    'zero' => ['0.0', 0],
    'seven tenths' => ['0.7', 7],
]);

it('parses user input into integer tenths without float arithmetic', function (int|float|string $input, ?int $tenths): void {
    expect(PointsFormat::parse($input))->toBe($tenths);
})->with([
    'whole string' => ['10', 100],
    'one decimal' => ['7.1', 71],
    'padded' => [' 6.5 ', 65],
    'trailing zero decimal' => ['5.50', 55],
    'zero' => ['0', 0],
    'integer' => [8, 80],
    'float with one decimal' => [7.1, 71],
    'two significant decimals' => ['5.55', null],
    'negative' => ['-1', null],
    'negative float' => [-0.5, null],
    'text' => ['ten', null],
    'empty' => ['', null],
    'leading dot' => ['.5', null],
    'trailing dot' => ['5.', null],
    'exponent' => ['1e3', null],
    'comma decimal' => ['5,5', null],
    'seven digits' => ['1234567', null],
]);

it('round trips every tenth up to the column maximum', function (): void {
    foreach ([0, 1, 9, 10, 11, 99, 100, 12345, 999999] as $tenths) {
        expect(PointsFormat::fromDecimal(PointsFormat::toDecimal($tenths)))->toBe($tenths)
            ->and(PointsFormat::parse(PointsFormat::toDecimal($tenths)))->toBe($tenths);
    }
});
