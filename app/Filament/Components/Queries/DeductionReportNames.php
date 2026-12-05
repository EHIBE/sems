<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Standings\Models\DeductionReport;

final class DeductionReportNames
{
    /**
     * @var array{events: array<int, string>, categories: array<int, string>, teams: array<int, string>, rounds: array<int, string>, people: array<int, string>}|null
     */
    private ?array $loaded = null;

    public function __construct(
        private readonly EventCatalog $catalog,
        private readonly RoundSchedule $rounds,
        private readonly ActorLookup $actors,
    ) {}

    /**
     * @return array<int, string> The scored events of the edition that take deduction reports, keyed by id, by name
     */
    public function reportableEvents(int $editionId): array
    {
        $events = array_filter($this->catalog->forEdition($editionId), static fn (EventData $event): bool => $event->countsTowardStandings() || $event->isSegment());
        $names = array_column(array_map(static fn (EventData $event): array => [$event->id, $event->name], $events), 1, 0);

        asort($names);

        return $names;
    }

    /**
     * @return array<int, string> The scored events of the edition that take addition reports, keyed by id, by name
     */
    public function additionEvents(int $editionId): array
    {
        $names = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if ($event->countsTowardStandings()) {
                $names[$event->id] = $event->name;
            }
        }

        asort($names);

        return $names;
    }

    /**
     * @return array<int, string> The teams entered in a scored event of the edition, keyed by team id, as "CODE - Name"
     */
    public function teamsOfEdition(int $editionId): array
    {
        $teams = [];

        foreach ($this->catalog->entriesForEvents(array_keys($this->additionEvents($editionId))) as $entries) {
            foreach ($entries as $entry) {
                $teams[$entry->teamId] = $entry->teamCode.' - '.$entry->teamName;
            }
        }

        asort($teams);

        return $teams;
    }

    /**
     * @return array<int, string> The categories with a scored event in the edition, keyed by id, by name
     */
    public function reportableCategories(int $editionId): array
    {
        $names = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if ($event->countsTowardStandings()) {
                $names[$event->categoryId] = $event->categoryName;
            }
        }

        asort($names);

        return $names;
    }

    /**
     * @return array<int, string> The teams entered in a scored event of the category, keyed by team id, as "CODE - Name"
     */
    public function teamsOfCategory(int $editionId, int $categoryId): array
    {
        $eventIds = [];
        $teams = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            if ($event->categoryId === $categoryId && $event->countsTowardStandings()) {
                $eventIds[] = $event->id;
            }
        }

        foreach ($this->catalog->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                $teams[$entry->teamId] = $entry->teamCode.' - '.$entry->teamName;
            }
        }

        asort($teams);

        return $teams;
    }

    public function isSegment(?int $eventId): bool
    {
        return $eventId !== null && ($this->catalog->find($eventId)?->isSegment() ?? false);
    }

    /**
     * @return array<int, string> The teams entered in the event, keyed by team id, as "CODE - Name"
     */
    public function teamsOf(int $eventId): array
    {
        $teams = [];

        foreach ($this->catalog->entries($eventId) as $entry) {
            $teams[$entry->teamId] = $entry->teamCode.' - '.$entry->teamName;
        }

        asort($teams);

        return $teams;
    }

    /**
     * @return array<int, string> The rounds of the event in sequence order, keyed by round id
     */
    public function roundsOf(int $eventId): array
    {
        return array_column(array_map(static fn (ScheduledRoundData $round): array => [$round->id, $round->name], $this->rounds->forEvents([$eventId])[$eventId] ?? []), 1, 0);
    }

    public function event(DeductionReport $report): string
    {
        $names = $this->names($report->edition_id);

        if ($report->event_id === null && $report->category_id === null) {
            return 'Whole edition';
        }

        return $report->category_id === null
            ? $names['events'][$report->event_id ?? 0] ?? 'Event '.$report->event_id
            : ($names['categories'][$report->category_id] ?? 'Category '.$report->category_id).' total';
    }

    public function team(DeductionReport $report): string
    {
        return $this->names($report->edition_id)['teams'][$report->team_id] ?? 'Team '.$report->team_id;
    }

    public function round(DeductionReport $report): ?string
    {
        return $report->round_id === null ? null : ($this->names($report->edition_id)['rounds'][$report->round_id] ?? 'Round '.$report->round_id);
    }

    public function person(DeductionReport $report, ?int $userId): ?string
    {
        return $userId === null ? null : ($this->names($report->edition_id)['people'][$userId] ?? 'User '.$userId);
    }

    /**
     * @return array{events: array<int, string>, categories: array<int, string>, teams: array<int, string>, rounds: array<int, string>, people: array<int, string>}
     */
    private function names(int $editionId): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $events = [];
        $categories = [];
        $teams = [];
        $rounds = [];
        $people = [];

        foreach ($this->catalog->forEdition($editionId) as $event) {
            $events[$event->id] = $event->name;
            $categories[$event->categoryId] = $event->categoryName;
        }

        foreach ($this->catalog->entriesForEvents(array_keys($events)) as $entries) {
            foreach ($entries as $entry) {
                $teams[$entry->teamId] = $entry->teamCode;
            }
        }

        foreach ($this->rounds->forEvents(array_keys($events)) as $eventRounds) {
            foreach ($eventRounds as $round) {
                $rounds[$round->id] = $round->name;
            }
        }

        $userIds = DeductionReport::query()->where('edition_id', $editionId)->get(['filed_by', 'reviewed_by'])
            ->flatMap(static fn (DeductionReport $report): array => array_filter([$report->filed_by, $report->reviewed_by], static fn (?int $id): bool => $id !== null))
            ->unique()
            ->values()
            ->all();

        foreach ($this->actors->byIds(array_values(array_map(intval(...), $userIds))) as $id => $actor) {
            $people[$id] = $actor->name;
        }

        return $this->loaded = ['events' => $events, 'categories' => $categories, 'teams' => $teams, 'rounds' => $rounds, 'people' => $people];
    }
}
