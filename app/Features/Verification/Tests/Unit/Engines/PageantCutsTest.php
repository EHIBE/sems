<?php

declare(strict_types=1);

use App\Features\Verification\Actions\Engines\ComputePageantFinalists;
use App\Features\Verification\Actions\Engines\ComputePageantRanking;
use App\Features\Verification\DTOs\PageantPlacementData;
use App\Features\Verification\DTOs\PageantSegmentScoresData;

/**
 * @param  array<int, int>  $scores
 */
function cutSegment(int $id, int $weight, array $scores, ?int $cut = null): PageantSegmentScoresData
{
    return new PageantSegmentScoresData($id, $weight, $scores, cutSize: $cut);
}

/**
 * @param  list<PageantPlacementData>  $placements
 * @return list<array{int, int, int}>
 */
function cutOrder(array $placements): array
{
    return array_map(static fn (PageantPlacementData $placement): array => [$placement->entryId, $placement->rank, $placement->totalThousandths], $placements);
}

it('ranks the finalists by the segments after the cut and keeps the cut entries after them by their score at the cut', function (): void {
    $placements = (new ComputePageantRanking)->execute([1, 2, 3, 4], [
        cutSegment(10, 4000, [1 => 90000, 2 => 80000, 3 => 70000, 4 => 60000], 2),
        cutSegment(11, 6000, [1 => 50000, 2 => 90000, 3 => 100000, 4 => 100000]),
    ]);

    expect(cutOrder($placements))->toBe([
        [2, 1, 90000],
        [1, 2, 50000],
        [3, 3, 70000],
        [4, 4, 60000],
    ]);
});

it('renormalizes the weights of the segments after the cut', function (): void {
    $placements = (new ComputePageantRanking)->execute([1, 2, 3], [
        cutSegment(10, 2000, [1 => 90000, 2 => 80000, 3 => 10000], 2),
        cutSegment(11, 3000, [1 => 60000, 2 => 70000, 3 => 100000]),
        cutSegment(12, 5000, [1 => 80000, 2 => 70000, 3 => 100000]),
    ]);

    expect(cutOrder($placements))->toBe([
        [1, 1, 72500],
        [2, 2, 70000],
        [3, 3, 10000],
    ]);
});

it('keeps every entry tied at the cut line', function (): void {
    $result = (new ComputePageantFinalists)->execute([1, 2, 3, 4], [cutSegment(10, 5000, [1 => 90000, 2 => 80000, 3 => 80000, 4 => 10000], 2)]);

    expect($result['survivors'])->toBe([1, 2, 3]);
    expect($result['eliminated'])->toBe([[4 => 10000]]);
    expect($result['nextIndex'])->toBe(1);
});

it('keeps everyone when the cut is larger than the field', function (): void {
    $placements = (new ComputePageantRanking)->execute([1, 2], [
        cutSegment(10, 5000, [1 => 90000, 2 => 80000], 5),
        cutSegment(11, 5000, [1 => 10000, 2 => 90000]),
    ]);

    expect(cutOrder($placements))->toBe([[2, 1, 90000], [1, 2, 10000]]);
});

it('applies a second cut to the finalists of the first', function (): void {
    $result = (new ComputePageantFinalists)->execute([1, 2, 3, 4], [
        cutSegment(10, 3000, [1 => 90000, 2 => 80000, 3 => 70000, 4 => 60000], 3),
        cutSegment(11, 3000, [1 => 10000, 2 => 50000, 3 => 40000, 4 => 100000], 2),
        cutSegment(12, 4000, [1 => 0, 2 => 0, 3 => 0, 4 => 0]),
    ]);

    expect($result['survivors'])->toBe([2, 3]);
    expect($result['eliminated'])->toBe([[4 => 60000], [1 => 10000]]);
    expect($result['nextIndex'])->toBe(2);
});
