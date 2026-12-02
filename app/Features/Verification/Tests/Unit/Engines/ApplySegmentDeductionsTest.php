<?php

declare(strict_types=1);

use App\Features\Standings\DTOs\SegmentDeductionData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Verification\Actions\Engines\ApplySegmentDeductions;

function fixedPoints(int $tenths): SegmentDeductionData
{
    return new SegmentDeductionData(DeductionKind::Fixed, $tenths, 0);
}

function pointsPerJudge(int $tenths): SegmentDeductionData
{
    return new SegmentDeductionData(DeductionKind::PerJudge, $tenths, 0);
}

function percentOfScore(int $hundredths): SegmentDeductionData
{
    return new SegmentDeductionData(DeductionKind::Percent, 0, $hundredths);
}

it('applies each kind of segment deduction to the raw score in thousandths', function (int $expected, SegmentDeductionData ...$deductions): void {
    expect((new ApplySegmentDeductions)->execute(88_456, array_values($deductions)))->toBe($expected);
})->with([
    'no deduction' => [88_456],
    'fixed points' => [85_456, fixedPoints(30)],
    'five points per judge under average lowers the score by five' => [83_456, pointsPerJudge(50)],
    'five percent of the raw score for an absence' => [84_033, percentOfScore(500)],
    'two percent of the raw score for being late' => [86_687, percentOfScore(200)],
    'percents add up and do not compound' => [82_264, percentOfScore(500), percentOfScore(200)],
    'every kind together, rounded once' => [74_264, fixedPoints(30), pointsPerJudge(50), percentOfScore(500), percentOfScore(200)],
]);

it('rounds half up once at the end', function (): void {
    expect((new ApplySegmentDeductions)->execute(10_001, [percentOfScore(5000)]))->toBe(5_001)
        ->and((new ApplySegmentDeductions)->execute(10_003, [percentOfScore(5000)]))->toBe(5_002);
});

it('never takes a segment score below zero', function (SegmentDeductionData ...$deductions): void {
    expect((new ApplySegmentDeductions)->execute(4_000, array_values($deductions)))->toBe(0);
})->with([
    'more points than the score' => [fixedPoints(50)],
    'percents over one hundred' => [percentOfScore(6000), percentOfScore(6000)],
    'exactly the score' => [fixedPoints(40)],
]);
