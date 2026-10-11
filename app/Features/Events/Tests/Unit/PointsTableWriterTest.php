<?php

declare(strict_types=1);

use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Support\PointsTableWriter;
use App\Features\Events\Tests\Support\FrozenClock;
use Carbon\CarbonImmutable;

function pointsWriter(): PointsTableWriter
{
    return new PointsTableWriter(new FrozenClock(CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC')));
}

it('normalizes valid rows into tenths keyed by rank in rank order', function (): void {
    $rows = [new PointsRowData(2, 80), new PointsRowData(1, 100), new PointsRowData(3, 80)];

    expect(pointsWriter()->normalize($rows))->toBe([1 => 100, 2 => 80, 3 => 80]);
});

it('treats no rows as an empty table', function (): void {
    expect(pointsWriter()->normalize([]))->toBe([]);
});

it('accepts a table with exactly 100 ranks', function (): void {
    $rows = array_map(fn (int $rank): PointsRowData => new PointsRowData($rank, 1000 - $rank), range(1, 100));

    expect(pointsWriter()->normalize($rows))->toHaveCount(100);
});

it('rejects rows that break a rule with the matching message', function (array $rows, string $message): void {
    /** @var array<int, PointsRowData> $input */
    $input = $rows;

    $attempt = fn (): array => pointsWriter()->normalize($input);

    expect($attempt)->toThrow(InvalidPointsTableException::class, $message);
})->with([
    'a gap' => [[new PointsRowData(1, 100), new PointsRowData(3, 80)], 'Ranks must be contiguous from 1.'],
    'a start above 1' => [[new PointsRowData(2, 100)], 'Ranks must be contiguous from 1.'],
    'a negative rank' => [[new PointsRowData(-1, 100), new PointsRowData(1, 50)], 'Ranks must be contiguous from 1.'],
    'a repeated rank' => [[new PointsRowData(1, 100), new PointsRowData(1, 100)], 'Each rank can appear only once.'],
    'rising points' => [[new PointsRowData(1, 80), new PointsRowData(2, 90)], 'Points must not increase as the rank gets worse.'],
    'negative points' => [[new PointsRowData(1, -1)], 'Points cannot be negative.'],
    'points above the column' => [[new PointsRowData(1, 1000000)], 'Points cannot be larger than 99999.9.'],
]);

it('rejects more than 100 rows', function (): void {
    $rows = array_map(fn (int $rank): PointsRowData => new PointsRowData($rank, 0), range(1, 101));

    expect(fn (): array => pointsWriter()->normalize($rows))->toThrow(InvalidPointsTableException::class, 'A points table can have at most 100 ranks.');
});

it('describes tenths as decimal strings keyed by rank', function (): void {
    expect(pointsWriter()->describe([1 => 100, 2 => 75, 3 => 0]))->toBe([1 => '10.0', 2 => '7.5', 3 => '0.0']);
});
