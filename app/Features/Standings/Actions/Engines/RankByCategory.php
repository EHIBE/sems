<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;

/**
 * Ranks teams by their points in one category: the counted event points after event deductions, less that
 * category's total deductions, additions left out. Ties break on that category's gold, silver and bronze, then stay tied.
 */
final readonly class RankByCategory
{
    /**
     * @param  array<int, StandingRowData>  $rows  Standings rows of every team
     * @return list<StandingRowData> The category view, in rank order and by team code within a tie
     */
    public function execute(array $rows, int $categoryId): array
    {
        $views = array_map(fn (StandingRowData $row): StandingRowData => $this->inCategory($row, $categoryId), array_values($rows));

        usort($views, static fn (StandingRowData $left, StandingRowData $right): int => [...self::standing($right), $left->teamCode, $left->teamId]
            <=> [...self::standing($left), $right->teamCode, $right->teamId]);

        return $this->ranked($views);
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @return list<int> Ids of the categories with at least one counted event, lowest first
     */
    public function countedCategories(array $rows): array
    {
        $ids = [];

        foreach ($rows as $row) {
            foreach ($row->lines as $line) {
                $ids[$line->categoryId] = $line->categoryId;
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @return array{int, int, int, int}
     */
    private static function standing(StandingRowData $row): array
    {
        return [$row->totalPointsTenths, $row->gold, $row->silver, $row->bronze];
    }

    /**
     * @param  list<StandingRowData>  $views
     * @return list<StandingRowData>
     */
    private function ranked(array $views): array
    {
        $ranked = [];

        foreach ($views as $index => $view) {
            $previous = $views[$index - 1] ?? null;
            $next = $views[$index + 1] ?? null;
            $sharesAbove = $previous instanceof StandingRowData && self::standing($previous) === self::standing($view);
            $rank = $sharesAbove ? $ranked[$index - 1]->rank : $index + 1;
            $tied = $sharesAbove || ($next instanceof StandingRowData && self::standing($next) === self::standing($view));

            $ranked[] = $this->withRank($view, $rank, $tied);
        }

        return $ranked;
    }

    private function inCategory(StandingRowData $row, int $categoryId): StandingRowData
    {
        $lines = array_values(array_filter($row->lines, static fn (EventPointsLineData $line): bool => $line->categoryId === $categoryId));
        $deducted = $row->categoryDeductions[$categoryId] ?? 0;

        return new StandingRowData(
            teamId: $row->teamId,
            teamCode: $row->teamCode,
            teamName: $row->teamName,
            squadName: $row->squadName,
            colorFill: $row->colorFill,
            colorText: $row->colorText,
            colorOutline: $row->colorOutline,
            rank: 0,
            totalPointsTenths: array_sum(array_map(static fn (EventPointsLineData $line): int => $line->adjustedTenths(), $lines)) - $deducted,
            gold: $this->medals($lines, Medal::Gold),
            silver: $this->medals($lines, Medal::Silver),
            bronze: $this->medals($lines, Medal::Bronze),
            eventsCounted: count(array_unique(array_map(static fn (EventPointsLineData $line): int => $line->eventId, $lines))),
            forfeitCount: count(array_filter($lines, static fn (EventPointsLineData $line): bool => ! $line->status->isCompeting())),
            tied: false,
            lines: $lines,
            categoryDeductions: $deducted === 0 ? [] : [$categoryId => $deducted],
        );
    }

    /**
     * @param  list<EventPointsLineData>  $lines
     */
    private function medals(array $lines, Medal $medal): int
    {
        return count(array_filter($lines, static fn (EventPointsLineData $line): bool => $line->medal === $medal));
    }

    private function withRank(StandingRowData $row, int $rank, bool $tied): StandingRowData
    {
        return new StandingRowData(
            teamId: $row->teamId,
            teamCode: $row->teamCode,
            teamName: $row->teamName,
            squadName: $row->squadName,
            colorFill: $row->colorFill,
            colorText: $row->colorText,
            colorOutline: $row->colorOutline,
            rank: $rank,
            totalPointsTenths: $row->totalPointsTenths,
            gold: $row->gold,
            silver: $row->silver,
            bronze: $row->bronze,
            eventsCounted: $row->eventsCounted,
            forfeitCount: $row->forfeitCount,
            tied: $tied,
            lines: $row->lines,
            categoryDeductions: $row->categoryDeductions,
        );
    }
}
