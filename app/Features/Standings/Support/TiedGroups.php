<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\TiedGroupData;

final readonly class TiedGroups
{
    /**
     * @return list<TiedGroupData> The groups of departments that share a rank and that no rule separates, best rank first
     */
    public function of(StandingsData $standings): array
    {
        $rowsByRank = [];

        foreach ($standings->rows as $row) {
            if ($row->tied) {
                $rowsByRank[$row->rank][] = $row;
            }
        }

        ksort($rowsByRank);

        $groups = [];

        foreach ($rowsByRank as $rank => $rows) {
            $groups[] = $this->group($rank, $rows);
        }

        return $groups;
    }

    /**
     * @param  list<StandingRowData>  $rows
     */
    private function group(int $rank, array $rows): TiedGroupData
    {
        usort($rows, static fn (StandingRowData $left, StandingRowData $right): int => $left->departmentId <=> $right->departmentId);

        $codesById = [];

        foreach ($rows as $row) {
            $codesById[$row->departmentId] = $row->departmentCode;
        }

        return new TiedGroupData($rank, array_keys($codesById), $codesById);
    }
}
