<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\DTOs\SessionData;

final class FakeEventCatalog implements EventCatalog
{
    public int $findCalls = 0;

    public int $currentEditionCalls = 0;

    public ?int $currentEditionId = 1;

    /**
     * @var array<int, EventData>
     */
    private array $events = [];

    /**
     * @var array<int, EventData>
     */
    private array $trashed = [];

    /**
     * @var array<int, list<EntryData>>
     */
    private array $entries = [];

    /**
     * @param  list<int>  $entryIds
     */
    public function add(EventData $event, array $entryIds = [], bool $isTrashed = false): void
    {
        if ($isTrashed) {
            $this->trashed[$event->id] = $event;

            return;
        }

        $this->events[$event->id] = $event;
        $this->entries[$event->id] = array_map(
            fn (int $entryId): EntryData => new EntryData($entryId, $event->id, $entryId, 'D'.$entryId, 'Team '.$entryId, 'Team '.$entryId, null),
            $entryIds,
        );
    }

    public function find(int $eventId): ?EventData
    {
        $this->findCalls++;

        return $this->events[$eventId] ?? null;
    }

    /**
     * @return array<int, EventData>
     */
    public function forEdition(int $editionId): array
    {
        return array_values(array_filter($this->events, fn (EventData $event): bool => $event->editionId === $editionId));
    }

    /**
     * @return array<int, EventData>
     */
    public function forCurrentEdition(): array
    {
        $this->currentEditionCalls++;

        if ($this->currentEditionId === null) {
            return [];
        }

        $current = $this->forEdition($this->currentEditionId);

        usort($current, fn (EventData $left, EventData $right): int => $left->name <=> $right->name);

        return $current;
    }

    /**
     * @return array<int, int>
     */
    public function allIdsForEdition(int $editionId): array
    {
        $ids = [];

        foreach ([...$this->events, ...$this->trashed] as $event) {
            if ($event->editionId === $editionId) {
                $ids[] = $event->id;
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * @return array<int, string>
     */
    public function search(string $term, int $limit = 25): array
    {
        $found = [];

        foreach ($this->forEdition($this->currentEditionId ?? 0) as $event) {
            if ($term === '' || str_contains(strtolower($event->name), strtolower($term))) {
                $found[$event->id] = $event->name;
            }
        }

        return array_slice($found, 0, $limit, true);
    }

    /**
     * @return array<int, EntryData>
     */
    public function entries(int $eventId): array
    {
        return $this->entries[$eventId] ?? [];
    }

    /**
     * @return array<int, SessionData>
     */
    public function sessions(int $eventId): array
    {
        return [];
    }

    public function entriesForEvents(array $eventIds): array
    {
        $entries = [];

        foreach ($eventIds as $eventId) {
            $eventEntries = $this->entries($eventId);

            if ($eventEntries !== []) {
                $entries[$eventId] = $eventEntries;
            }
        }

        return $entries;
    }

    public function sessionsForEvents(array $eventIds): array
    {
        return [];
    }

    public function pointsTable(int $eventId): PointsTableData
    {
        return new PointsTableData($eventId, []);
    }

    public function pointsTablesForEvents(array $eventIds): array
    {
        $tables = [];

        foreach ($eventIds as $eventId) {
            $tables[$eventId] = $this->pointsTable($eventId);
        }

        return $tables;
    }
}
