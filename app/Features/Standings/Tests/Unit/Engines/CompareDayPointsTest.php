<?php

declare(strict_types=1);

use App\Features\Standings\Actions\Engines\CompareDayPoints;
use App\Features\Standings\DTOs\DayComparisonRowData;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsRowData;
use App\Features\Standings\Enums\DayStatus;

/**
 * @param  list<DayPointsRowData>  $rows
 */
function comparedDay(array $rows): DayPointsData
{
    return new DayPointsData([], '2026-12-14', DayStatus::Final, $rows, [], [], null, null, false);
}

function comparedRow(int $teamId, string $code, int $rank, int $dayTenths): DayPointsRowData
{
    return new DayPointsRowData($teamId, $code, $code.' squad', $rank, null, $dayTenths, $dayTenths, null);
}

it('puts the points and the ranks of two days side by side with the difference, best rank on the second day first', function (): void {
    $dayA = comparedDay([comparedRow(1, 'BC', 1, 100), comparedRow(2, 'CEAT', 2, 80)]);
    $dayB = comparedDay([comparedRow(2, 'CEAT', 1, 140), comparedRow(1, 'BC', 2, 100), comparedRow(3, 'SHS', 3, 50)]);

    $rows = new CompareDayPoints()->execute($dayA, $dayB);

    expect(array_map(static fn (DayComparisonRowData $row): array => [$row->teamCode, $row->dayATenths, $row->dayBTenths, $row->differenceTenths(), $row->rankA, $row->rankB], $rows))->toBe([
        ['CEAT', 80, 140, 60, 2, 1],
        ['BC', 100, 100, 0, 1, 2],
        ['SHS', 0, 50, 50, 3, 3],
    ]);
});

it('gives no rows when the second day has no teams', function (): void {
    expect(new CompareDayPoints()->execute(comparedDay([comparedRow(1, 'BC', 1, 100)]), comparedDay([])))->toBe([]);
});
