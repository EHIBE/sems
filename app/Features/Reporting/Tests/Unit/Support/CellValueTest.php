<?php

declare(strict_types=1);

use App\Features\Reporting\Support\CellValue;

it('prefixes text that a spreadsheet would run as a formula', function (string $text): void {
    expect(CellValue::text($text))->toBe("'".$text)
        ->and(CellValue::sheet($text))->toBe("'".$text);
})->with(['=HYPERLINK("x")', '+1', '-cmd', '@SUM(A1)', "\tTab", "\rReturn", '-', '- 5']);

it('keeps numbers as numbers', function (int|float|string $value, int|float|string $sheet): void {
    expect(CellValue::text($value))->toBe((string) $value)
        ->and(CellValue::sheet($value))->toBe($sheet);
})->with([
    'negative decimal text' => ['-12.5', -12.5],
    'integer text' => ['42', 42],
    'zero point' => ['0.5', 0.5],
    'negative integer' => [-3, -3],
    'float' => [1.25, 1.25],
]);

it('keeps codes with leading zeros and ordinary text as text', function (): void {
    expect(CellValue::sheet('007'))->toBe('007')
        ->and(CellValue::sheet('1st, 12.5'))->toBe('1st, 12.5')
        ->and(CellValue::text(null))->toBe('')
        ->and(CellValue::sheet(null))->toBeNull();
});
