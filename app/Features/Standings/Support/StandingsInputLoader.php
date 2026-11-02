<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ScoredEventFacts;
use App\Features\Standings\DTOs\StandingDepartmentInput;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingsFacts;
use App\Features\Standings\DTOs\TieDecisionInput;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\TieDecision;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\DTOs\ResultEntryData;

final readonly class StandingsInputLoader
{
    public function __construct(
        private EventCatalog $catalog,
        private OfficialResults $results,
        private TieBreakRules $rules,
        private OverallScoring $scoring,
    ) {}

    public function facts(int $editionId): StandingsFacts
    {
        $departments = [];
        $events = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if (! $event->isScored) {
                continue;
            }

            $entries = $this->catalog->entries($event->id);

            foreach ($entries as $entry) {
                $departments[$entry->departmentId] ??= $this->department($entry);
            }

            $events[$event->id] = $this->scoredEvent($event, $entries);
        }

        ksort($departments);

        return new StandingsFacts(
            editionId: $editionId,
            departments: $departments,
            events: $events,
            rules: $this->rules->forEdition($editionId),
            tieDecisions: $this->tieDecisions($editionId),
            scoring: $this->scoring->forEdition($editionId),
        );
    }

    public function input(StandingsFacts $facts, StandingView $view): ComputeStandingsInput
    {
        $events = [];

        foreach ($this->officialResults($facts, $view) as $result) {
            $scored = $facts->events[$result->eventId] ?? null;

            if ($scored instanceof ScoredEventFacts) {
                $events[] = $this->eventInput($scored, $result);
            }
        }

        return new ComputeStandingsInput($view, array_values($facts->departments), $events, $facts->rules, $facts->tieDecisions, $facts->scoring);
    }

    /**
     * @return array<int, OfficialResultData>
     */
    private function officialResults(StandingsFacts $facts, StandingView $view): array
    {
        if ($facts->events === []) {
            return [];
        }

        return $this->results->forEvents(array_keys($facts->events), $view->resultView());
    }

    private function department(EntryData $entry): StandingDepartmentInput
    {
        return new StandingDepartmentInput(
            id: $entry->departmentId,
            code: $entry->departmentCode,
            name: $entry->departmentName,
            teamName: $entry->teamName,
            colorFill: $entry->colorFill,
            colorText: $entry->colorText,
            colorOutline: $entry->colorOutline,
        );
    }

    /**
     * @param  array<int, EntryData>  $entries
     */
    private function scoredEvent(EventData $event, array $entries): ScoredEventFacts
    {
        $departmentByEntry = [];

        foreach ($entries as $entry) {
            $departmentByEntry[$entry->id] = $entry->departmentId;
        }

        return new ScoredEventFacts(
            eventId: $event->id,
            eventName: $event->name,
            categoryId: $event->categoryId,
            categoryName: $event->categoryName,
            tiePolicy: $event->tiePolicy,
            forfeitPolicy: $event->forfeitPolicy,
            tenthsByRank: $this->catalog->pointsTable($event->id)->tenthsByRank,
            departmentByEntry: $departmentByEntry,
        );
    }

    private function eventInput(ScoredEventFacts $event, OfficialResultData $result): StandingEventInput
    {
        return new StandingEventInput(
            eventId: $event->eventId,
            eventName: $event->eventName,
            categoryId: $event->categoryId,
            categoryName: $event->categoryName,
            tiePolicy: $event->tiePolicy,
            forfeitPolicy: $event->forfeitPolicy,
            tenthsByRank: $event->tenthsByRank,
            departmentByEntry: $event->departmentByEntry,
            versionId: $result->versionId,
            versionNumber: $result->versionNumber,
            corrected: $result->corrected,
            releasedAt: $result->publishedAt,
            entries: $this->entries($result->entries),
            previousEntries: $this->entries($result->previousPublishedEntries),
        );
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return array<int, EntryResultData>
     */
    private function entries(array $entries): array
    {
        return array_map(
            static fn (ResultEntryData $entry): EntryResultData => new EntryResultData($entry->eventEntryId, $entry->status, $entry->rank),
            array_values($entries),
        );
    }

    /**
     * @return array<int, TieDecisionInput>
     */
    private function tieDecisions(int $editionId): array
    {
        return TieDecision::query()
            ->where('edition_id', $editionId)
            ->orderBy('id')
            ->get(['id', 'department_ids', 'decided_order'])
            ->map(static fn (TieDecision $decision): TieDecisionInput => $decision->toInput())
            ->all();
    }
}
