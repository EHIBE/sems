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
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingTeamInput;
use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use App\Features\Standings\Support\TeamTally;
use App\Features\Standings\Support\TieBreakOrdering;

final readonly class ComputeStandings
{
    public function __construct(
        private ComputeEventPoints $eventPoints,
        private TieBreakOrdering $ordering,
        private ComputeOverallScores $overallScores,
        private ApplyOnePlacePerCollege $onePlacePerCollege = new ApplyOnePlacePerCollege,
    ) {}

    public function execute(ComputeStandingsInput $input): ComputeStandingsResult
    {
        $tallies = $this->tallies($input->teams);
        $events = [];

        foreach ($this->eventsById($input->events) as $event) {
            $events[] = $this->tallyEvent($event, $tallies);
        }

        foreach ($input->deductions as $deduction) {
            $tally = $tallies[$deduction->teamId] ?? null;

            if ($deduction->categoryId !== null) {
                $tally?->deductCategory($deduction->categoryId, $deduction->occurredOn, $deduction->pointsTenths);
            } elseif ($deduction->eventId !== null) {
                $tally?->deduct($deduction->eventId, $deduction->pointsTenths);
            }
        }

        foreach ($input->additions as $addition) {
            ($tallies[$addition->teamId] ?? null)?->add($addition->awardedOn, $addition->pointsTenths);
        }

        if ($input->scoring->isPercentage()) {
            $this->assignOverallScores($input, $tallies);
        }

        $groups = $this->ordering->order($tallies, $input->rules, $input->tieDecisions);

        return new ComputeStandingsResult($this->rows($groups), $this->mostRecentFirst($events), $input->scoring->method);
    }

    /**
     * @param  array<int, TeamTally>  $tallies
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

        $tenthsByTeam = array_map(static fn (TeamTally $tally): array => $tally->tenthsByCategory(), $tallies);

        foreach ($this->overallScores->execute($tenthsByTeam, $input->scoring->weights) as $teamId => $overall) {
            $tallies[$teamId]->assignOverall($overall);
        }
    }

    /**
     * @param  array<int, StandingTeamInput>  $teams
     * @return array<int, TeamTally>
     */
    private function tallies(array $teams): array
    {
        $tallies = [];

        foreach ($teams as $team) {
            if (isset($tallies[$team->id])) {
                throw InvalidStandingsInputException::duplicateTeam($team->id);
            }

            $tallies[$team->id] = new TeamTally($team);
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
     * @param  array<int, TeamTally>  $tallies
     */
    private function tallyEvent(StandingEventInput $event, array $tallies): StandingEventData
    {
        $ranked = $this->rank($event, $event->entries);

        foreach ($ranked->entries as $entry) {
            $this->teamOf($event, $entry->entryId, $tallies)->record($entry->entryId, new EventPointsLineData(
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
            array_values($event->isOnePlacePerCollege ? $this->onePlacePerCollege->execute($entries, $event->teamByEntry) : $entries),
            $event->tenthsByRank,
            $event->tiePolicy,
            $event->forfeitPolicy,
        ));
    }

    /**
     * @param  array<int, TeamTally>  $tallies
     * @return list<EventRankData>
     */
    private function ranks(StandingEventInput $event, EventPointsResult $ranked, array $tallies): array
    {
        $ranks = [];

        foreach ($ranked->entries as $entry) {
            if ($entry->displayedRank === null) {
                continue;
            }

            $team = $this->teamOf($event, $entry->entryId, $tallies)->team;

            $ranks[] = new EventRankData($team->id, $team->code, $entry->displayedRank);
        }

        usort($ranks, static fn (EventRankData $left, EventRankData $right): int => [$left->rank, $left->teamCode, $left->teamId]
            <=> [$right->rank, $right->teamCode, $right->teamId]);

        return $ranks;
    }

    /**
     * @param  array<int, TeamTally>  $tallies
     */
    private function teamOf(StandingEventInput $event, int $entryId, array $tallies): TeamTally
    {
        $teamId = $event->teamByEntry[$entryId]
            ?? throw InvalidStandingsInputException::unknownEntry($event->eventId, $entryId);

        return $tallies[$teamId]
            ?? throw InvalidStandingsInputException::unknownTeam($event->eventId, $teamId);
    }

    /**
     * @param  list<list<TeamTally>>  $groups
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
     * @param  list<TeamTally>  $group
     * @return list<TeamTally>
     */
    private function presented(array $group): array
    {
        usort($group, static fn (TeamTally $left, TeamTally $right): int => [$left->team->code, $left->team->id]
            <=> [$right->team->code, $right->team->id]);

        return $group;
    }

    private function row(TeamTally $tally, int $rank, bool $tied): StandingRowData
    {
        $team = $tally->team;

        return new StandingRowData(
            teamId: $team->id,
            teamCode: $team->code,
            teamName: $team->name,
            squadName: $team->squadName,
            colorFill: $team->colorFill,
            colorText: $team->colorText,
            colorOutline: $team->colorOutline,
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
            additionsTenths: $tally->additionsTenths(),
            additionsByDay: $tally->additionsByDay(),
            categoryDeductionsByDay: $tally->categoryDeductionsByDay(),
            categoryDeductions: $tally->categoryDeductions(),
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
