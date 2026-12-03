<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\OverallScoreData;
use App\Features\Standings\DTOs\StandingTeamInput;

final class TeamTally
{
    private int $totalTenths = 0;

    private int $forfeits = 0;

    private ?OverallScoreData $overall = null;

    /**
     * @var array<string, int>
     */
    private array $medals = [];

    /**
     * @var array<int, true>
     */
    private array $eventIds = [];

    /**
     * @var array<int, EventPointsLineData>
     */
    private array $linesByEntry = [];

    /**
     * @var array<int, int> Deducted tenths keyed by event id
     */
    private array $deductedByEvent = [];

    /**
     * @var array<int, true> Category ids of the counted events
     */
    private array $categoryIds = [];

    /**
     * @var array<int, int> Category deducted tenths keyed by category id
     */
    private array $deductedByCategory = [];

    /**
     * @var array<string, int> Category deducted tenths keyed by the Manila day they count on
     */
    private array $categoryDeductedByDay = [];

    /**
     * @var array<string, int> Added tenths keyed by awarded day
     */
    private array $addedByDay = [];

    public function __construct(public readonly StandingTeamInput $team) {}

    public function record(int $entryId, EventPointsLineData $line): void
    {
        $this->totalTenths += $line->pointsTenths;
        $this->eventIds[$line->eventId] = true;
        $this->categoryIds[$line->categoryId] = true;
        $this->linesByEntry[$entryId] = $line;

        if ($line->medal instanceof Medal) {
            $this->medals[$line->medal->value] = ($this->medals[$line->medal->value] ?? 0) + 1;
        }

        if (! $line->status->isCompeting()) {
            $this->forfeits++;
        }
    }

    public function deduct(int $eventId, int $tenths): void
    {
        if (! isset($this->eventIds[$eventId])) {
            return;
        }

        $this->totalTenths -= $tenths;
        $this->deductedByEvent[$eventId] = ($this->deductedByEvent[$eventId] ?? 0) + $tenths;
    }

    public function deductCategory(int $categoryId, ?string $occurredOn, int $tenths): void
    {
        if (! isset($this->categoryIds[$categoryId])) {
            return;
        }

        $this->totalTenths -= $tenths;
        $this->deductedByCategory[$categoryId] = ($this->deductedByCategory[$categoryId] ?? 0) + $tenths;

        if ($occurredOn !== null) {
            $this->categoryDeductedByDay[$occurredOn] = ($this->categoryDeductedByDay[$occurredOn] ?? 0) + $tenths;
        }
    }

    /**
     * @return array<string, int> Category deducted tenths keyed by the Manila day they count on, oldest first
     */
    public function categoryDeductionsByDay(): array
    {
        $byDay = $this->categoryDeductedByDay;

        ksort($byDay, SORT_STRING);

        return $byDay;
    }

    /**
     * @return array<int, int> Category deducted tenths keyed by category id, lowest id first
     */
    public function categoryDeductions(): array
    {
        $byCategory = $this->deductedByCategory;

        ksort($byCategory);

        return $byCategory;
    }

    public function add(string $awardedOn, int $tenths): void
    {
        $this->totalTenths += $tenths;
        $this->addedByDay[$awardedOn] = ($this->addedByDay[$awardedOn] ?? 0) + $tenths;
    }

    public function additionsTenths(): int
    {
        return array_sum($this->addedByDay);
    }

    /**
     * @return array<string, int> Added tenths keyed by awarded day, oldest first
     */
    public function additionsByDay(): array
    {
        $byDay = $this->addedByDay;

        ksort($byDay, SORT_STRING);

        return $byDay;
    }

    public function totalTenths(): int
    {
        return $this->totalTenths;
    }

    public function assignOverall(OverallScoreData $overall): void
    {
        $this->overall = $overall;
    }

    public function overall(): ?OverallScoreData
    {
        return $this->overall;
    }

    public function leadingValue(): int
    {
        return $this->overall instanceof OverallScoreData ? $this->overall->scoreHundredths : $this->totalTenths;
    }

    /**
     * @return array<int, int> Points in integer tenths keyed by category id
     */
    public function tenthsByCategory(): array
    {
        $tenths = [];

        foreach ($this->lines() as $line) {
            $tenths[$line->categoryId] = ($tenths[$line->categoryId] ?? 0) + $line->adjustedTenths();
        }

        foreach ($this->deductedByCategory as $categoryId => $deducted) {
            $tenths[$categoryId] = ($tenths[$categoryId] ?? 0) - $deducted;
        }

        return $tenths;
    }

    public function gold(): int
    {
        return $this->medals[Medal::Gold->value] ?? 0;
    }

    public function silver(): int
    {
        return $this->medals[Medal::Silver->value] ?? 0;
    }

    public function bronze(): int
    {
        return $this->medals[Medal::Bronze->value] ?? 0;
    }

    public function forfeits(): int
    {
        return $this->forfeits;
    }

    public function eventsCounted(): int
    {
        return count($this->eventIds);
    }

    public function bestRankIn(int $eventId): ?int
    {
        $best = null;

        foreach ($this->linesByEntry as $line) {
            if ($line->eventId !== $eventId || $line->displayedRank === null) {
                continue;
            }

            $best = $best === null ? $line->displayedRank : min($best, $line->displayedRank);
        }

        return $best;
    }

    public function tenthsInCategory(int $categoryId): int
    {
        return $this->tenthsByCategory()[$categoryId] ?? 0;
    }

    /**
     * @return list<EventPointsLineData>
     */
    public function lines(): array
    {
        $entryIds = array_keys($this->linesByEntry);

        usort($entryIds, fn (int $left, int $right): int => $this->sortKey($left) <=> $this->sortKey($right));

        $lines = [];
        $deducted = [];

        foreach ($entryIds as $entryId) {
            $line = $this->linesByEntry[$entryId];
            $lines[] = isset($deducted[$line->eventId]) ? $line : $this->withDeduction($line);
            $deducted[$line->eventId] = true;
        }

        return $lines;
    }

    private function withDeduction(EventPointsLineData $line): EventPointsLineData
    {
        return new EventPointsLineData(
            eventId: $line->eventId,
            categoryId: $line->categoryId,
            eventName: $line->eventName,
            status: $line->status,
            displayedRank: $line->displayedRank,
            pointsTenths: $line->pointsTenths,
            medal: $line->medal,
            deductedTenths: $this->deductedByEvent[$line->eventId] ?? 0,
        );
    }

    /**
     * @return array{int, int, int}
     */
    private function sortKey(int $entryId): array
    {
        $line = $this->linesByEntry[$entryId];

        return [$line->eventId, $line->displayedRank ?? PHP_INT_MAX, $entryId];
    }
}
