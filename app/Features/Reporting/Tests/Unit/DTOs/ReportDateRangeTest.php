<?php

declare(strict_types=1);

use App\Features\Reporting\DTOs\ReportDateRange;
use App\Features\Reporting\Exceptions\InvalidExportException;

it('turns manila dates into utc bounds that cover both whole days', function (): void {
    $range = ReportDateRange::fromInput('2026-12-01', '2026-12-31', 'Asia/Manila');

    expect($range->startsAt()->toDateTimeString())->toBe('2026-11-30 16:00:00')
        ->and($range->endsAt()->toDateTimeString())->toBe('2026-12-31 15:59:59')
        ->and($range->label())->toBe('1 Dec 2026 to 31 Dec 2026');
});

it('accepts a single day', function (): void {
    expect(ReportDateRange::fromInput('2026-12-14', '2026-12-14', 'Asia/Manila')->label())->toBe('14 Dec 2026 to 14 Dec 2026');
});

it('rejects a bad range', function (mixed $from, mixed $to, string $message): void {
    expect(fn (): ReportDateRange => ReportDateRange::fromInput($from, $to, 'Asia/Manila'))->toThrow(InvalidExportException::class, $message);
})->with([
    'more than 31 days' => ['2026-12-01', '2027-01-01', 'at most 31 days'],
    'end before start' => ['2026-12-14', '2026-12-13', 'on or before'],
    'missing start' => [null, '2026-12-13', 'Choose a date range'],
    'not a date' => ['yesterday', '2026-12-13', 'Choose a date range'],
    'impossible date' => ['2026-02-30', '2026-03-01', 'valid date range'],
]);
