<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\DTOs\EventPointsInput;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingRowData;

final class StandingsOracle
{
    /**
     * @return list<string>
     */
    public static function violations(ComputeStandingsInput $input, ComputeStandingsResult $result): array
    {
        $violations = [];

        if (count($result->rows) !== count($input->departments)) {
            $violations[] = 'the standings do not list every department exactly once';
        }

        foreach ($result->rows as $row) {
            array_push($violations, ...self::rowViolations($row));
        }

        array_push($violations, ...self::orderViolations($input->rules, $result->rows));

        return $violations;
    }

    public static function awardedTenths(ComputeStandingsInput $input): int
    {
        $engine = new ComputeEventPoints;
        $awarded = 0;

        foreach ($input->events as $event) {
            $points = $engine->execute(new EventPointsInput(array_values($event->entries), $event->tenthsByRank, $event->tiePolicy, $event->forfeitPolicy));

            foreach ($points->entries as $entry) {
                $awarded += $entry->pointsTenths;
            }
        }

        return $awarded;
    }

    /**
     * @return list<string>
     */
    private static function rowViolations(StandingRowData $row): array
    {
        $violations = [];
        $lines = $row->lines;

        if ($row->totalPointsTenths !== array_sum(array_map(static fn (EventPointsLineData $line): int => $line->pointsTenths, $lines))) {
            $violations[] = "{$row->departmentCode}: the total is not the sum of its lines";
        }

        foreach ([[Medal::Gold, $row->gold], [Medal::Silver, $row->silver], [Medal::Bronze, $row->bronze]] as [$medal, $count]) {
            if ($count !== count(array_filter($lines, static fn (EventPointsLineData $line): bool => $line->medal === $medal))) {
                $violations[] = "{$row->departmentCode}: the {$medal->value} count is not the medals of its lines";
            }
        }

        if ($row->forfeitCount !== count(array_filter($lines, static fn (EventPointsLineData $line): bool => ! $line->status->isCompeting()))) {
            $violations[] = "{$row->departmentCode}: the forfeit count is not the non-competing lines";
        }

        if ($row->eventsCounted !== count(array_unique(array_map(static fn (EventPointsLineData $line): int => $line->eventId, $lines)))) {
            $violations[] = "{$row->departmentCode}: the events counted are not the distinct events of its lines";
        }

        return $violations;
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     * @param  array<int, StandingRowData>  $rows
     * @return list<string>
     */
    private static function orderViolations(array $rules, array $rows): array
    {
        $violations = [];
        $keys = array_map(static fn (StandingRowData $row): array => self::key($rules, $row), array_values($rows));
        $rows = array_values($rows);

        foreach ($rows as $index => $row) {
            $better = 0;
            $equal = 0;

            foreach ($keys as $other => $key) {
                $better += $key < $keys[$index] ? 1 : 0;
                $equal += $other !== $index && $key === $keys[$index] ? 1 : 0;
            }

            if ($row->rank !== 1 + $better) {
                $violations[] = "{$row->departmentCode}: rank {$row->rank} is not 1 + the {$better} departments ahead";
            }

            if ($row->tied !== ($equal > 0)) {
                $violations[] = "{$row->departmentCode}: the tied flag disagrees with the departments that no rule separates";
            }

            if ($index > 0 && $keys[$index - 1] > $keys[$index]) {
                $violations[] = "{$row->departmentCode}: listed before a better department";
            }
        }

        return $violations;
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     * @return list<int>
     */
    private static function key(array $rules, StandingRowData $row): array
    {
        $key = [-$row->totalPointsTenths];
        $ordered = array_values($rules);

        usort($ordered, static fn (TieBreakRuleData $left, TieBreakRuleData $right): int => $left->position <=> $right->position);

        foreach ($ordered as $rule) {
            $part = self::part($rule, $row);

            if ($part !== null) {
                $key[] = $part;
            }
        }

        return $key;
    }

    private static function part(TieBreakRuleData $rule, StandingRowData $row): ?int
    {
        return match ($rule->type) {
            TieRuleType::TotalPoints, TieRuleType::Manual => null,
            TieRuleType::GoldCount => -$row->gold,
            TieRuleType::SilverCount => -$row->silver,
            TieRuleType::BronzeCount => -$row->bronze,
            TieRuleType::FewerForfeits => $row->forfeitCount,
            TieRuleType::EventRank => self::bestRank($row, $rule->parameterEventId),
            TieRuleType::CategoryPoints => -self::categoryTenths($row, $rule->parameterCategoryId),
        };
    }

    private static function bestRank(StandingRowData $row, ?int $eventId): int
    {
        $best = PHP_INT_MAX;

        foreach ($row->lines as $line) {
            if ($line->eventId === $eventId && $line->displayedRank !== null) {
                $best = min($best, $line->displayedRank);
            }
        }

        return $best;
    }

    private static function categoryTenths(StandingRowData $row, ?int $categoryId): int
    {
        $tenths = 0;

        foreach ($row->lines as $line) {
            if ($line->categoryId === $categoryId) {
                $tenths += $line->pointsTenths;
            }
        }

        return $tenths;
    }
}
