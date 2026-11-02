<?php

declare(strict_types=1);

namespace App\Features\Standings\Actions\Engines;

use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\EventPointsInput;
use App\Features\Scoring\DTOs\EventPointsResult;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingDepartmentInput;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use App\Features\Standings\Support\DepartmentTally;
use App\Features\Standings\Support\TieBreakOrdering;

final readonly class ComputeStandings
{
    public function __construct(
        private ComputeEventPoints $eventPoints,
        private TieBreakOrdering $ordering,
        private ComputeOverallScores $overallScores,
    ) {}

    public function execute(ComputeStandingsInput $input): ComputeStandingsResult
    {
        $tallies = $this->tallies($input->departments);
        $events = [];

        foreach ($this->eventsById($input->events) as $event) {
            $events[] = $this->tallyEvent($event, $tallies);
        }

        if ($input->scoring->isPercentage()) {
            $this->assignOverallScores($input, $tallies);
        }

        $groups = $this->ordering->order($tallies, $input->rules, $input->tieDecisions);

        return new ComputeStandingsResult($this->rows($groups), $this->mostRecentFirst($events), $input->scoring->method);
    }

    /**
     * @param  array<int, DepartmentTally>  $tallies
     */
    private function assignOverallScores(ComputeStandingsInput $input, array $tallies): void
    {
        $weighted = [];

        foreach ($input->scoring->weights as $weight) {
            $weighted[$weight->categoryId] = true;
        }

        foreach ($input->events as $event) {
            if (! isset($weighted[$event->categoryId])) {
                throw InvalidStandingsInputException::categoryWithoutWeight($event->eventId, $event->categoryId);
            }
        }

        $tenthsByDepartment = array_map(static fn (DepartmentTally $tally): array => $tally->tenthsByCategory(), $tallies);

        foreach ($this->overallScores->execute($tenthsByDepartment, $input->scoring->weights) as $departmentId => $overall) {
            $tallies[$departmentId]->assignOverall($overall);
        }
    }

    /**
     * @param  array<int, StandingDepartmentInput>  $departments
     * @return array<int, DepartmentTally>
     */
    private function tallies(array $departments): array
    {
        $tallies = [];

        foreach ($departments as $department) {
            if (isset($tallies[$department->id])) {
                throw InvalidStandingsInputException::duplicateDepartment($department->id);
            }

            $tallies[$department->id] = new DepartmentTally($department);
        }

        return $tallies;
    }

    /**
     * @param  array<int, StandingEventInput>  $events
     * @return list<StandingEventInput>
     */
    private function eventsById(array $events): array
    {
        $seen = [];

        foreach ($events as $event) {
            if (isset($seen[$event->eventId])) {
                throw InvalidStandingsInputException::duplicateEvent($event->eventId);
            }

            $seen[$event->eventId] = true;
        }

        $sorted = array_values($events);

        usort($sorted, static fn (StandingEventInput $left, StandingEventInput $right): int => $left->eventId <=> $right->eventId);

        return $sorted;
    }

    /**
     * @param  array<int, DepartmentTally>  $tallies
     */
    private function tallyEvent(StandingEventInput $event, array $tallies): StandingEventData
    {
        $ranked = $this->rank($event, $event->entries);

        foreach ($ranked->entries as $entry) {
            $this->departmentOf($event, $entry->entryId, $tallies)->record($entry->entryId, new EventPointsLineData(
                eventId: $event->eventId,
                categoryId: $event->categoryId,
                eventName: $event->eventName,
                status: $entry->status,
                displayedRank: $entry->displayedRank,
                pointsTenths: $entry->pointsTenths,
                medal: $entry->medal,
            ));
        }

        return new StandingEventData(
            eventId: $event->eventId,
            eventName: $event->eventName,
            categoryName: $event->categoryName,
            versionId: $event->versionId,
            versionNumber: $event->versionNumber,
            corrected: $event->corrected,
            releasedAt: $event->releasedAt,
            ranks: $this->ranks($event, $ranked, $tallies),
            previousRanks: $event->previousEntries === []
                ? []
                : $this->ranks($event, $this->rank($event, $event->previousEntries), $tallies),
        );
    }

    /**
     * @param  array<int, EntryResultData>  $entries
     */
    private function rank(StandingEventInput $event, array $entries): EventPointsResult
    {
        return $this->eventPoints->execute(new EventPointsInput(
            array_values($entries),
            $event->tenthsByRank,
            $event->tiePolicy,
            $event->forfeitPolicy,
        ));
    }

    /**
     * @param  array<int, DepartmentTally>  $tallies
     * @return list<EventRankData>
     */
    private function ranks(StandingEventInput $event, EventPointsResult $ranked, array $tallies): array
    {
        $ranks = [];

        foreach ($ranked->entries as $entry) {
            if ($entry->displayedRank === null) {
                continue;
            }

            $department = $this->departmentOf($event, $entry->entryId, $tallies)->department;

            $ranks[] = new EventRankData($department->id, $department->code, $entry->displayedRank);
        }

        usort($ranks, static fn (EventRankData $left, EventRankData $right): int => [$left->rank, $left->departmentCode, $left->departmentId]
            <=> [$right->rank, $right->departmentCode, $right->departmentId]);

        return $ranks;
    }

    /**
     * @param  array<int, DepartmentTally>  $tallies
     */
    private function departmentOf(StandingEventInput $event, int $entryId, array $tallies): DepartmentTally
    {
        $departmentId = $event->departmentByEntry[$entryId]
            ?? throw InvalidStandingsInputException::unknownEntry($event->eventId, $entryId);

        return $tallies[$departmentId]
            ?? throw InvalidStandingsInputException::unknownDepartment($event->eventId, $departmentId);
    }

    /**
     * @param  list<list<DepartmentTally>>  $groups
     * @return list<StandingRowData>
     */
    private function rows(array $groups): array
    {
        $rows = [];
        $rank = 1;

        foreach ($groups as $group) {
            $tied = count($group) > 1;

            foreach ($this->presented($group) as $tally) {
                $rows[] = $this->row($tally, $rank, $tied);
            }

            $rank += count($group);
        }

        return $rows;
    }

    /**
     * @param  list<DepartmentTally>  $group
     * @return list<DepartmentTally>
     */
    private function presented(array $group): array
    {
        usort($group, static fn (DepartmentTally $left, DepartmentTally $right): int => [$left->department->code, $left->department->id]
            <=> [$right->department->code, $right->department->id]);

        return $group;
    }

    private function row(DepartmentTally $tally, int $rank, bool $tied): StandingRowData
    {
        $department = $tally->department;

        return new StandingRowData(
            departmentId: $department->id,
            departmentCode: $department->code,
            departmentName: $department->name,
            teamName: $department->teamName,
            colorFill: $department->colorFill,
            colorText: $department->colorText,
            colorOutline: $department->colorOutline,
            rank: $rank,
            totalPointsTenths: $tally->totalTenths(),
            gold: $tally->gold(),
            silver: $tally->silver(),
            bronze: $tally->bronze(),
            eventsCounted: $tally->eventsCounted(),
            forfeitCount: $tally->forfeits(),
            tied: $tied,
            lines: $tally->lines(),
            scoreHundredths: $tally->overall()?->scoreHundredths,
            categoryScores: $tally->overall()->categories ?? [],
        );
    }

    /**
     * @param  list<StandingEventData>  $events
     * @return list<StandingEventData>
     */
    private function mostRecentFirst(array $events): array
    {
        usort($events, static fn (StandingEventData $left, StandingEventData $right): int => [$right->releasedAt?->getTimestamp() ?? PHP_INT_MIN, $right->versionId, $left->eventId]
            <=> [$left->releasedAt?->getTimestamp() ?? PHP_INT_MIN, $left->versionId, $right->eventId]);

        return $events;
    }
}
