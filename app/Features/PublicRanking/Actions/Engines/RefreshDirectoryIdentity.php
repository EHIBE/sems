<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions\Engines;

use App\Features\Directory\DTOs\TeamData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;

final readonly class RefreshDirectoryIdentity
{
    /**
     * @param  array<int, TeamData>  $teams  Current teams by id
     * @param  array<int, string>  $categoryNames  Current category names by category id
     */
    public function execute(StandingsData $standings, array $teams, array $categoryNames): StandingsData
    {
        $eventCategories = $this->eventCategories($standings->rows);

        return new StandingsData(
            editionId: $standings->editionId,
            view: $standings->view,
            computedAt: $standings->computedAt,
            inputsHash: $standings->inputsHash,
            rows: array_map(fn (StandingRowData $row): StandingRowData => $this->row($row, $teams[$row->teamId] ?? null), $standings->rows),
            events: array_map(
                fn (StandingEventData $event): StandingEventData => $this->event($event, $teams, $this->categoryName($event, $eventCategories, $categoryNames)),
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

    private function row(StandingRowData $row, ?TeamData $team): StandingRowData
    {
        if (! $team instanceof TeamData) {
            return $row;
        }

        return new StandingRowData(
            teamId: $row->teamId,
            teamCode: $team->code,
            teamName: $team->name,
            squadName: $team->squadName,
            colorFill: $team->colorFill,
            colorText: $team->colorText,
            colorOutline: $team->colorOutline,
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
     * @param  array<int, TeamData>  $teams
     */
    private function event(StandingEventData $event, array $teams, string $categoryName): StandingEventData
    {
        return new StandingEventData(
            eventId: $event->eventId,
            eventName: $event->eventName,
            categoryName: $categoryName,
            versionId: $event->versionId,
            versionNumber: $event->versionNumber,
            corrected: $event->corrected,
            releasedAt: $event->releasedAt,
            ranks: $this->ranks($event->ranks, $teams),
            previousRanks: $this->ranks($event->previousRanks, $teams),
        );
    }

    /**
     * @param  array<int, EventRankData>  $ranks
     * @param  array<int, TeamData>  $teams
     * @return array<int, EventRankData>
     */
    private function ranks(array $ranks, array $teams): array
    {
        return array_map(
            static fn (EventRankData $rank): EventRankData => new EventRankData(
                teamId: $rank->teamId,
                teamCode: $teams[$rank->teamId]->code ?? $rank->teamCode,
                rank: $rank->rank,
            ),
            $ranks,
        );
    }
}
