<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\Contracts\VenueList;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Support\EntryMapper;

final readonly class EloquentEventCatalog implements EventCatalog
{
    private const int MAX_SEARCH_LIMIT = 100;

    private const string LIKE_ESCAPE = '!';

    public function __construct(
        private CategoryList $categories,
        private TeamList $teams,
        private VenueList $venues,
        private CurrentEdition $editions,
    ) {}

    public function find(int $eventId): ?EventData
    {
        $event = Event::query()->find($eventId);

        if (! $event instanceof Event) {
            return null;
        }

        return $event->toData(
            $this->categoryNames()[$event->category_id] ?? '',
            $this->editions->find($event->edition_id)?->isRehearsal() ?? false,
        );
    }

    public function forEdition(int $editionId): array
    {
        return $this->eventsOf($editionId, $this->editions->find($editionId)?->isRehearsal() ?? false);
    }

    public function forCurrentEdition(): array
    {
        $edition = $this->editions->resolve();

        if (! $edition instanceof EditionData) {
            return [];
        }

        return $this->eventsOf($edition->id, $edition->isRehearsal());
    }

    public function allIdsForEdition(int $editionId): array
    {
        $ids = [];

        $events = Event::withTrashed()
            ->where('edition_id', $editionId)
            ->orderBy('id')
            ->get(['id']);

        foreach ($events as $event) {
            $ids[] = $event->id;
        }

        return $ids;
    }

    public function search(string $term, int $limit = 25): array
    {
        $edition = $this->editions->resolve();

        if (! $edition instanceof EditionData) {
            return [];
        }

        $names = [];

        $events = Event::query()
            ->where('edition_id', $edition->id)
            ->whereRaw("name like ? escape '".self::LIKE_ESCAPE."'", ['%'.$this->escapeLike($term).'%'])
            ->orderBy('name')
            ->orderBy('id')
            ->limit(max(1, min($limit, self::MAX_SEARCH_LIMIT)))
            ->get(['id', 'name']);

        foreach ($events as $event) {
            $names[$event->id] = $event->name;
        }

        return $names;
    }

    public function entries(int $eventId): array
    {
        return $this->entriesForEvents([$eventId])[$eventId] ?? [];
    }

    public function entriesForEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $teams = [];

        foreach ($this->teams->all() as $team) {
            $teams[$team->id] = $team;
        }

        $entries = [];

        $rows = EventEntry::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->get(['id', 'event_id', 'team_id', 'label']);

        foreach ($rows as $row) {
            if (isset($teams[$row->team_id])) {
                $entries[$row->event_id][] = EntryMapper::toData($row, $teams[$row->team_id]);
            }
        }

        return array_map(static function (array $eventEntries): array {
            usort(
                $eventEntries,
                static fn (EntryData $left, EntryData $right): int => [$left->teamCode, $left->label ?? '', $left->id] <=> [$right->teamCode, $right->label ?? '', $right->id],
            );

            return $eventEntries;
        }, $entries);
    }

    public function sessions(int $eventId): array
    {
        return $this->sessionsForEvents([$eventId])[$eventId] ?? [];
    }

    public function sessionsForEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $venueNames = $this->venueNames();
        $sessions = [];

        $rows = EventSession::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->get(['id', 'event_id', 'venue_id', 'starts_at', 'ends_at', 'label', 'day_number']);

        foreach ($rows as $row) {
            $sessions[$row->event_id][] = $row->toData($row->venue_id === null ? null : ($venueNames[$row->venue_id] ?? null));
        }

        return $sessions;
    }

    public function pointsTable(int $eventId): PointsTableData
    {
        return $this->pointsTablesForEvents([$eventId])[$eventId];
    }

    public function pointsTablesForEvents(array $eventIds): array
    {
        $tenthsByEvent = array_fill_keys($eventIds, []);

        if ($tenthsByEvent === []) {
            return [];
        }

        $rows = PointsTableRow::query()
            ->whereIn('event_id', array_keys($tenthsByEvent))
            ->orderBy('rank')
            ->get(['id', 'event_id', 'rank', 'points']);

        foreach ($rows as $row) {
            $tenthsByEvent[$row->event_id][$row->rank] = $row->tenths();
        }

        $tables = [];

        foreach ($tenthsByEvent as $eventId => $tenthsByRank) {
            $tables[$eventId] = new PointsTableData($eventId, $tenthsByRank);
        }

        return $tables;
    }

    /**
     * @return array<int, EventData>
     */
    private function eventsOf(int $editionId, bool $editionIsRehearsal): array
    {
        $categoryNames = $this->categoryNames();
        $events = [];

        foreach (Event::query()->where('edition_id', $editionId)->orderBy('name')->orderBy('id')->get() as $event) {
            $events[] = $event->toData($categoryNames[$event->category_id] ?? '', $editionIsRehearsal);
        }

        return $events;
    }

    /**
     * @return array<int, string>
     */
    private function categoryNames(): array
    {
        $names = [];

        foreach ($this->categories->all() as $category) {
            $names[$category->id] = $category->name;
        }

        return $names;
    }

    /**
     * @return array<int, string>
     */
    private function venueNames(): array
    {
        $names = [];

        foreach ($this->venues->all() as $venue) {
            $names[$venue->id] = $venue->name;
        }

        return $names;
    }

    private function escapeLike(string $term): string
    {
        return str_replace(
            [self::LIKE_ESCAPE, '%', '_'],
            [self::LIKE_ESCAPE.self::LIKE_ESCAPE, self::LIKE_ESCAPE.'%', self::LIKE_ESCAPE.'_'],
            $term,
        );
    }
}
