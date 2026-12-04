<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Standings\DTOs\DayComparisonRowData;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\DTOs\DayPointsRowData;

final readonly class CompareDayPoints
{
    /**
     * @return list<DayComparisonRowData> One row per team of day B, best rank on day B first. A team missing on day A counts zero points and takes the last rank
     */
    public function execute(DayPointsData $dayA, DayPointsData $dayB): array
    {
        $before = [];

        foreach ($dayA->rows as $row) {
            $before[$row->teamId] = $row;
        }

        $rows = array_map(static function (DayPointsRowData $row) use ($before, $dayA): DayComparisonRowData {
            $own = $before[$row->teamId] ?? null;

            return new DayComparisonRowData(
                teamId: $row->teamId,
                teamCode: $row->teamCode,
                squadName: $row->squadName,
                dayATenths: $own->dayTenths ?? 0,
                dayBTenths: $row->dayTenths,
                rankA: $own->rank ?? count($dayA->rows) + 1,
                rankB: $row->rank,
            );
        }, $dayB->rows);

        usort($rows, static fn (DayComparisonRowData $one, DayComparisonRowData $two): int => [$one->rankB, $one->teamCode] <=> [$two->rankB, $two->teamCode]);

        return $rows;
    }
}
