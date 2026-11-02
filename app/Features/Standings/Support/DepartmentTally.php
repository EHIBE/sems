<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\OverallScoreData;
use App\Features\Standings\DTOs\StandingDepartmentInput;

final class DepartmentTally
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

    public function __construct(public readonly StandingDepartmentInput $department) {}

    public function record(int $entryId, EventPointsLineData $line): void
    {
        $this->totalTenths += $line->pointsTenths;
        $this->eventIds[$line->eventId] = true;
        $this->linesByEntry[$entryId] = $line;

        if ($line->medal instanceof Medal) {
            $this->medals[$line->medal->value] = ($this->medals[$line->medal->value] ?? 0) + 1;
        }

        if (! $line->status->isCompeting()) {
            $this->forfeits++;
        }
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

        foreach ($this->linesByEntry as $line) {
            $tenths[$line->categoryId] = ($tenths[$line->categoryId] ?? 0) + $line->pointsTenths;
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
        $tenths = 0;

        foreach ($this->linesByEntry as $line) {
            if ($line->categoryId === $categoryId) {
                $tenths += $line->pointsTenths;
            }
        }

        return $tenths;
    }

    /**
     * @return list<EventPointsLineData>
     */
    public function lines(): array
    {
        $entryIds = array_keys($this->linesByEntry);

        usort($entryIds, fn (int $left, int $right): int => $this->sortKey($left) <=> $this->sortKey($right));

        return array_map(fn (int $entryId): EventPointsLineData => $this->linesByEntry[$entryId], $entryIds);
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
