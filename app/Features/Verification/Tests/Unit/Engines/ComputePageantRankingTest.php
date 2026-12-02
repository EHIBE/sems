<?php

declare(strict_types=1);

use App\Features\Verification\Actions\Engines\ComputePageantRanking;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;
use App\Features\Verification\Exceptions\InvalidPageantRankingException;

const PAGEANT_CEAT = 1;
const PAGEANT_BC = 2;
const PAGEANT_CHS = 3;
const PAGEANT_CEAS = 4;

/**
 * The flattened 2026 COA weights in hundredths, keyed by a segment id: Hiyas on the Go, Closed-Door Interview, Advocacy Campaign Video, Talent, Advocacy Campaign Speech, Production Number, Sports Attire, Festival Attire, Evening Gown and Formal Wear, Final Q and A.
 *
 * @return array<int, int>
 */
function pageantWeights(): array
{
    return [11 => 120, 12 => 420, 13 => 240, 14 => 420, 15 => 600, 16 => 400, 17 => 400, 18 => 600, 19 => 800, 20 => 6000];
}

/**
 * @param  array<int, list<int>>  $scores  Entry id to its ten segment scores in thousandths, in the order of pageantWeights()
 * @return list<PageantSegmentScoresData>
 */
function pageantSegments(array $scores): array
{
    $segments = [];
    $position = 0;

    foreach (pageantWeights() as $segmentId => $weight) {
        $segments[] = new PageantSegmentScoresData($segmentId, $weight, array_map(static fn (array $row): int => $row[$position], $scores));
        $position++;
    }

    return $segments;
}

/**
 * @param  list<PageantPlacementData>  $placements
 * @return array<int, array{int, int}>
 */
function pageantOrder(array $placements): array
{
    $order = [];

    foreach ($placements as $placement) {
        $order[$placement->entryId] = [$placement->rank, $placement->totalThousandths];
    }

    return $order;
}

it('reproduces the 2026 Binibini crown of the COA consolidated sheet', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC, PAGEANT_CHS, PAGEANT_CEAS], pageantSegments([
        PAGEANT_CEAT => [99167, 80000, 86667, 81667, 91000, 87400, 87800, 88800, 52400, 85000],
        PAGEANT_BC => [92875, 81667, 87667, 87667, 93600, 92000, 93400, 92000, 55800, 83200],
        PAGEANT_CHS => [97500, 86000, 88000, 81333, 92400, 90600, 92400, 92800, 53200, 90000],
        PAGEANT_CEAS => [97500, 93000, 92000, 88333, 92800, 93600, 93200, 95000, 56200, 97400],
    ]));

    expect(pageantOrder($placements))->toBe([
        PAGEANT_CEAS => [1, 92670],
        PAGEANT_CHS => [2, 86998],
        PAGEANT_BC => [3, 83267],
        PAGEANT_CEAT => [4, 83048],
    ]);
});

it('reproduces the 2026 Ginoo crown of the COA consolidated sheet', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC, PAGEANT_CHS, PAGEANT_CEAS], pageantSegments([
        PAGEANT_CEAT => [97875, 86000, 90333, 82000, 87800, 92200, 90400, 90200, 53000, 87600],
        PAGEANT_BC => [69708, 87333, 87333, 91667, 88800, 91600, 92400, 88400, 55200, 90400],
        PAGEANT_CHS => [96875, 93000, 91667, 86667, 92200, 87600, 94200, 92000, 52400, 86200],
        PAGEANT_CEAS => [96292, 97333, 91333, 89000, 90600, 93000, 91400, 93400, 55600, 98200],
    ]));

    expect(pageantOrder($placements))->toBe([
        PAGEANT_CEAS => [1, 92957],
        PAGEANT_BC => [2, 87098],
        PAGEANT_CEAT => [3, 85182],
        PAGEANT_CHS => [4, 85145],
    ]);
});

it('reports what each segment adds to the weighted total', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT], [
        new PageantSegmentScoresData(31, 4000, [PAGEANT_CEAT => 90000]),
        new PageantSegmentScoresData(32, 6000, [PAGEANT_CEAT => 80500]),
    ]);

    expect($placements[0]->contributionsThousandths)->toBe([31 => 36000, 32 => 48300])
        ->and($placements[0]->totalThousandths)->toBe(84300);
});

it('gives an entry that did not compete in a segment zero there', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC], [
        new PageantSegmentScoresData(31, 5000, [PAGEANT_CEAT => 90000, PAGEANT_BC => 0]),
        new PageantSegmentScoresData(32, 5000, [PAGEANT_CEAT => 70000, PAGEANT_BC => 95000]),
    ]);

    expect(pageantOrder($placements))->toBe([PAGEANT_CEAT => [1, 80000], PAGEANT_BC => [2, 47500]]);
});

it('shares a place between equal totals at three decimals and skips the next place', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC, PAGEANT_CHS], [
        new PageantSegmentScoresData(31, 10000, [PAGEANT_CEAT => 80000, PAGEANT_BC => 90000, PAGEANT_CHS => 90000]),
    ]);

    expect(pageantOrder($placements))->toBe([PAGEANT_BC => [1, 90000], PAGEANT_CHS => [1, 90000], PAGEANT_CEAT => [3, 80000]]);
});

it('rounds the weighted total half up at the third decimal', function (): void {
    $placements = (new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC], [
        new PageantSegmentScoresData(31, 3333, [PAGEANT_CEAT => 1, PAGEANT_BC => 2]),
        new PageantSegmentScoresData(32, 6667, [PAGEANT_CEAT => 1, PAGEANT_BC => 0]),
    ]);

    expect(pageantOrder($placements))->toBe([PAGEANT_CEAT => [1, 1], PAGEANT_BC => [1, 1]]);
});

it('refuses weights that do not total 100 and a pageant without entries', function (): void {
    expect(fn (): array => (new ComputePageantRanking)->execute([PAGEANT_CEAT], [new PageantSegmentScoresData(31, 9500, [PAGEANT_CEAT => 1000])]))
        ->toThrow(InvalidPageantRankingException::class, 'The segment weights of the pageant do not total 100.')
        ->and(fn (): array => (new ComputePageantRanking)->execute([], [new PageantSegmentScoresData(31, 10000, [])]))
        ->toThrow(InvalidPageantRankingException::class, 'The pageant has no entries to rank.');
});

/**
 * @param  list<array<int, int>>  $tiebreakers
 * @return array<int, array{int, int}>
 */
function tiedCrown(array $tiebreakers): array
{
    return pageantOrder((new ComputePageantRanking)->execute([PAGEANT_CEAT, PAGEANT_BC, PAGEANT_CHS, PAGEANT_CEAS], [
        new PageantSegmentScoresData(31, 10000, [PAGEANT_CEAT => 90000, PAGEANT_BC => 85000, PAGEANT_CHS => 85000, PAGEANT_CEAS => 80000]),
    ], $tiebreakers));
}

it('orders only the tied entries by an approved tiebreaker and keeps every total and other place', function (): void {
    expect(tiedCrown([[PAGEANT_CHS => 1, PAGEANT_BC => 2]]))->toBe([
        PAGEANT_CEAT => [1, 90000],
        PAGEANT_CHS => [2, 85000],
        PAGEANT_BC => [3, 85000],
        PAGEANT_CEAS => [4, 80000],
    ]);
});

it('keeps the place shared when the tiebreaker ties again and lets a later tiebreaker break it', function (): void {
    expect(tiedCrown([[PAGEANT_CHS => 1, PAGEANT_BC => 1]]))->toBe([
        PAGEANT_CEAT => [1, 90000],
        PAGEANT_BC => [2, 85000],
        PAGEANT_CHS => [2, 85000],
        PAGEANT_CEAS => [4, 80000],
    ])->and(tiedCrown([[PAGEANT_CHS => 1, PAGEANT_BC => 1], [PAGEANT_BC => 1, PAGEANT_CHS => 2]]))->toBe([
        PAGEANT_CEAT => [1, 90000],
        PAGEANT_BC => [2, 85000],
        PAGEANT_CHS => [3, 85000],
        PAGEANT_CEAS => [4, 80000],
    ]);
});

it('ignores a tiebreaker whose entries are no longer exactly one tie', function (): void {
    $unbroken = [
        PAGEANT_CEAT => [1, 90000],
        PAGEANT_BC => [2, 85000],
        PAGEANT_CHS => [2, 85000],
        PAGEANT_CEAS => [4, 80000],
    ];

    expect(tiedCrown([[PAGEANT_CHS => 1]]))->toBe($unbroken)
        ->and(tiedCrown([[PAGEANT_CEAS => 1, PAGEANT_BC => 2]]))->toBe($unbroken)
        ->and(tiedCrown([[PAGEANT_CEAT => 1, PAGEANT_BC => 2, PAGEANT_CHS => 3]]))->toBe($unbroken);
});
