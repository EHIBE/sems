<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\DTOs\ScoredEventFacts;
use App\Features\Standings\DTOs\StandingEventInput;
use App\Features\Standings\DTOs\StandingsFacts;
use App\Features\Standings\DTOs\StandingTeamInput;
use App\Features\Standings\DTOs\TieDecisionInput;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Models\TieDecision;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use Illuminate\Database\Eloquent\Builder;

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
        $teams = [];
        $events = [];
        $scored = array_values(array_filter($this->catalog->forEdition($editionId), static fn (EventData $event): bool => $event->countsTowardStandings()));
        $scoredIds = array_map(static fn (EventData $event): int => $event->id, $scored);
        $entriesByEvent = $this->catalog->entriesForEvents($scoredIds);
        $tables = $this->catalog->pointsTablesForEvents($scoredIds);

        foreach ($scored as $event) {
            $entries = $entriesByEvent[$event->id] ?? [];

            foreach ($entries as $entry) {
                $teams[$entry->teamId] ??= $this->team($entry);
            }

            $events[$event->id] = $this->scoredEvent($event, $entries, $tables[$event->id]->tenthsByRank);
        }

        ksort($teams);

        $deliberation = Deliberation::query()->where('edition_id', $editionId)->value('status');
        $status = $deliberation instanceof DeliberationStatus ? $deliberation : DeliberationStatus::NotStarted;

        return new StandingsFacts(
            editionId: $editionId,
            teams: $teams,
            events: $events,
            rules: $this->rules->forEdition($editionId),
            tieDecisions: $this->tieDecisions($editionId),
            scoring: $this->scoring->forEdition($editionId),
            deliberation: $status,
            deductions: $status === DeliberationStatus::NotStarted ? [] : $this->deductions($editionId),
            additions: $this->additions($editionId),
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

        $applies = $facts->deliberation->appliesDeductionsTo($view);
        $deductions = $applies ? $facts->deductions : [];
        $additions = $applies ? $facts->additions : array_filter($facts->additions, static fn (AdditionInput $addition): bool => $addition->isAward);

        return new ComputeStandingsInput($view, array_values($facts->teams), $events, $facts->rules, $facts->tieDecisions, $facts->scoring, $deductions, array_values($additions));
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

    private function team(EntryData $entry): StandingTeamInput
    {
        return new StandingTeamInput(
            id: $entry->teamId,
            code: $entry->teamCode,
            name: $entry->teamName,
            squadName: $entry->squadName,
            colorFill: $entry->colorFill,
            colorText: $entry->colorText,
            colorOutline: $entry->colorOutline,
        );
    }

    /**
     * @param  array<int, EntryData>  $entries
     * @param  array<int, int>  $tenthsByRank
     */
    private function scoredEvent(EventData $event, array $entries, array $tenthsByRank): ScoredEventFacts
    {
        $teamByEntry = [];

        foreach ($entries as $entry) {
            $teamByEntry[$entry->id] = $entry->teamId;
        }

        return new ScoredEventFacts(
            eventId: $event->id,
            eventName: $event->name,
            categoryId: $event->categoryId,
            categoryName: $event->categoryName,
            tiePolicy: $event->tiePolicy,
            forfeitPolicy: $event->forfeitPolicy,
            tenthsByRank: $tenthsByRank,
            teamByEntry: $teamByEntry,
            isOnePlacePerCollege: $event->isOnePlacePerCollege,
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
            teamByEntry: $event->teamByEntry,
            versionId: $result->versionId,
            versionNumber: $result->versionNumber,
            corrected: $result->corrected,
            releasedAt: $result->publishedAt,
            entries: $this->entries($result->entries),
            previousEntries: $this->entries($result->previousPublishedEntries),
            isOnePlacePerCollege: $event->isOnePlacePerCollege,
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
     * @return array<int, DeductionInput>
     */
    private function deductions(int $editionId): array
    {
        $deductions = Deduction::query()
            ->where('edition_id', $editionId)
            ->whereNull('removed_at')
            ->orderBy('id')
            ->get(['id', 'event_id', 'category_id', 'team_id', 'points_tenths', 'deduction_report_id', 'created_at']);

        $reportIds = $deductions->whereNotNull('category_id')->pluck('deduction_report_id')->filter()->values()->all();
        $occurredAt = $reportIds === [] ? [] : DeductionReport::query()->whereIn('id', $reportIds)->get(['id', 'occurred_at'])
            ->mapWithKeys(static fn (DeductionReport $report): array => [$report->id => $report->occurred_at])
            ->all();

        return $deductions
            ->map(static fn (Deduction $deduction): DeductionInput => $deduction->toInput($occurredAt[$deduction->deduction_report_id ?? 0] ?? null))
            ->all();
    }

    /**
     * @return array<int, AdditionInput>
     */
    private function additions(int $editionId): array
    {
        return Addition::query()
            ->where('edition_id', $editionId)
            ->whereNull('removed_at')
            ->withExists(['awardWinner' => static fn (Builder $query): Builder => $query->whereNull('removed_at')])
            ->orderBy('id')
            ->get(['id', 'team_id', 'event_id', 'awarded_on', 'points_tenths'])
            ->map(static fn (Addition $addition): AdditionInput => new AdditionInput($addition->id, $addition->team_id, $addition->event_id, $addition->awarded_on->toDateString(), $addition->points_tenths, (bool) $addition->getAttribute('award_winner_exists')))
            ->all();
    }

    /**
     * @return array<int, TieDecisionInput>
     */
    private function tieDecisions(int $editionId): array
    {
        return TieDecision::query()
            ->where('edition_id', $editionId)
            ->orderBy('id')
            ->get(['id', 'team_ids', 'decided_order'])
            ->map(static fn (TieDecision $decision): TieDecisionInput => $decision->toInput())
            ->all();
    }
}
