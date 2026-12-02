<?php

declare(strict_types=1);

use App\Features\Standings\DTOs\SegmentDeductionData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Verification\Actions\Engines\ApplySegmentDeductions;
use App\Features\Verification\Actions\Engines\ComputePageantRanking;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;

const EXJ_CEAT = 1;
const EXJ_BC = 2;
const EXJ_CHS = 3;

const EXJ_ON_THE_GO = 11;
const EXJ_TALENT = 14;
const EXJ_FINAL = 20;

/**
 * The 2026 Hiyas segment weights in hundredths of the prefilled template, keyed by segment id.
 *
 * @return array<int, int>
 */
function exjWeights(): array
{
    return [EXJ_ON_THE_GO => 120, 12 => 420, 13 => 240, EXJ_TALENT => 420, 15 => 600, 16 => 400, 17 => 400, 18 => 600, 19 => 800, EXJ_FINAL => 6000];
}

/**
 * @return array<int, array<int, int>> Segment id to entry id to the approved raw score in thousandths
 */
function exjRawScores(): array
{
    $scores = [];

    foreach (array_keys(exjWeights()) as $segmentId) {
        $scores[$segmentId] = [EXJ_CEAT => 80_000, EXJ_BC => 80_000, EXJ_CHS => 70_000];
    }

    $scores[EXJ_ON_THE_GO] = [EXJ_CEAT => 90_000, EXJ_BC => 83_700, EXJ_CHS => 70_000];
    $scores[EXJ_TALENT] = [EXJ_CEAT => 85_000, EXJ_BC => 77_000, EXJ_CHS => 70_000];
    $scores[EXJ_FINAL] = [EXJ_CEAT => 88_500, EXJ_BC => 88_500, EXJ_CHS => 70_000];

    return $scores;
}

/**
 * @return array<int, array<int, list<SegmentDeductionData>>> Segment id to entry id to its approved segment deductions
 */
function exjDeductions(): array
{
    return [
        EXJ_ON_THE_GO => [EXJ_CEAT => [
            new SegmentDeductionData(DeductionKind::Percent, 0, 500),
            new SegmentDeductionData(DeductionKind::Percent, 0, 200),
        ]],
        EXJ_TALENT => [EXJ_CEAT => [
            new SegmentDeductionData(DeductionKind::PerJudge, 50, 0),
            new SegmentDeductionData(DeductionKind::Fixed, 30, 0),
        ]],
    ];
}

/**
 * @return list<PageantSegmentScoresData>
 */
function exjSegments(): array
{
    $engine = new ApplySegmentDeductions;
    $segments = [];
    $deductions = exjDeductions();

    foreach (exjRawScores() as $segmentId => $raw) {
        $final = [];

        foreach ($raw as $entryId => $score) {
            $final[$entryId] = $engine->execute($score, $deductions[$segmentId][$entryId] ?? []);
        }

        $segments[] = new PageantSegmentScoresData($segmentId, exjWeights()[$segmentId], $final);
    }

    return $segments;
}

/**
 * @param  list<PageantPlacementData>  $placements
 * @return array<int, array{int, int}>
 */
function exjCrown(array $placements): array
{
    $crown = [];

    foreach ($placements as $placement) {
        $crown[$placement->entryId] = [$placement->rank, $placement->totalThousandths];
    }

    return $crown;
}

it('lowers Hiyas on the Go by 5 and 2 percent of the raw score and Talent by 5 points per judge and 3 fixed points', function (): void {
    $segments = [];

    foreach (exjSegments() as $segment) {
        $segments[$segment->segmentEventId] = $segment->scoresThousandths;
    }

    expect($segments[EXJ_ON_THE_GO])->toBe([EXJ_CEAT => 83_700, EXJ_BC => 83_700, EXJ_CHS => 70_000])
        ->and($segments[EXJ_TALENT])->toBe([EXJ_CEAT => 77_000, EXJ_BC => 77_000, EXJ_CHS => 70_000]);
});

it('weighs every segment into a crown where the deductions leave CEAT and BC tied', function (): void {
    $placements = (new ComputePageantRanking)->execute([EXJ_CEAT, EXJ_BC, EXJ_CHS], exjSegments());

    expect(exjCrown($placements))->toBe([EXJ_CEAT => [1, 85_018], EXJ_BC => [1, 85_018], EXJ_CHS => [3, 70_000]])
        ->and($placements[0]->contributionsThousandths)->toBe([
            EXJ_ON_THE_GO => 1_004,
            12 => 3_360,
            13 => 1_920,
            EXJ_TALENT => 3_234,
            15 => 4_800,
            16 => 3_200,
            17 => 3_200,
            18 => 4_800,
            19 => 6_400,
            EXJ_FINAL => 53_100,
        ]);
});

it('breaks the tie with the Final Q and A tiebreaker and keeps every total and the third place', function (): void {
    $placements = (new ComputePageantRanking)->execute([EXJ_CEAT, EXJ_BC, EXJ_CHS], exjSegments(), [[EXJ_BC => 1, EXJ_CEAT => 2]]);

    expect(exjCrown($placements))->toBe([EXJ_BC => [1, 85_018], EXJ_CEAT => [2, 85_018], EXJ_CHS => [3, 70_000]]);
});
