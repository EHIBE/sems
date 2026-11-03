<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions\Engines;

use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;

final readonly class RefreshDirectoryIdentity
{
    /**
     * @param  array<int, DepartmentData>  $departments  Current departments by id
     * @param  array<int, string>  $categoryNames  Current category names by category id
     */
    public function execute(StandingsData $standings, array $departments, array $categoryNames): StandingsData
    {
        $eventCategories = $this->eventCategories($standings->rows);

        return new StandingsData(
            editionId: $standings->editionId,
            view: $standings->view,
            computedAt: $standings->computedAt,
            inputsHash: $standings->inputsHash,
            rows: array_map(fn (StandingRowData $row): StandingRowData => $this->row($row, $departments[$row->departmentId] ?? null), $standings->rows),
            events: array_map(
                fn (StandingEventData $event): StandingEventData => $this->event($event, $departments, $this->categoryName($event, $eventCategories, $categoryNames)),
                $standings->events,
            ),
            method: $standings->method,
        );
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @return array<int, int> Category id by event id
     */
    private function eventCategories(array $rows): array
    {
        $categories = [];

        foreach ($rows as $row) {
            foreach ($row->lines as $line) {
                $categories[$line->eventId] = $line->categoryId;
            }
        }

        return $categories;
    }

    /**
     * @param  array<int, int>  $eventCategories
     * @param  array<int, string>  $categoryNames
     */
    private function categoryName(StandingEventData $event, array $eventCategories, array $categoryNames): string
    {
        $categoryId = $eventCategories[$event->eventId] ?? null;

        if ($categoryId === null) {
            return $event->categoryName;
        }

        return $categoryNames[$categoryId] ?? $event->categoryName;
    }

    private function row(StandingRowData $row, ?DepartmentData $department): StandingRowData
    {
        if (! $department instanceof DepartmentData) {
            return $row;
        }

        return new StandingRowData(
            departmentId: $row->departmentId,
            departmentCode: $department->code,
            departmentName: $department->name,
            teamName: $department->teamName,
            colorFill: $department->colorFill,
            colorText: $department->colorText,
            colorOutline: $department->colorOutline,
            rank: $row->rank,
            totalPointsTenths: $row->totalPointsTenths,
            gold: $row->gold,
            silver: $row->silver,
            bronze: $row->bronze,
            eventsCounted: $row->eventsCounted,
            forfeitCount: $row->forfeitCount,
            tied: $row->tied,
            lines: $row->lines,
            scoreHundredths: $row->scoreHundredths,
            categoryScores: $row->categoryScores,
        );
    }

    /**
     * @param  array<int, DepartmentData>  $departments
     */
    private function event(StandingEventData $event, array $departments, string $categoryName): StandingEventData
    {
        return new StandingEventData(
            eventId: $event->eventId,
            eventName: $event->eventName,
            categoryName: $categoryName,
            versionId: $event->versionId,
            versionNumber: $event->versionNumber,
            corrected: $event->corrected,
            releasedAt: $event->releasedAt,
            ranks: $this->ranks($event->ranks, $departments),
            previousRanks: $this->ranks($event->previousRanks, $departments),
        );
    }

    /**
     * @param  array<int, EventRankData>  $ranks
     * @param  array<int, DepartmentData>  $departments
     * @return array<int, EventRankData>
     */
    private function ranks(array $ranks, array $departments): array
    {
        return array_map(
            static fn (EventRankData $rank): EventRankData => new EventRankData(
                departmentId: $rank->departmentId,
                departmentCode: $departments[$rank->departmentId]->code ?? $rank->departmentCode,
                rank: $rank->rank,
            ),
            $ranks,
        );
    }
}
