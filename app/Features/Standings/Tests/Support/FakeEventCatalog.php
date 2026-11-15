<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use Carbon\CarbonImmutable;

final class FakeEventCatalog implements EventCatalog
{
    /**
     * @var array<int, EventData>
     */
    private array $events = [];

    /**
     * @var array<int, array<int, EntryData>>
     */
    private array $entries = [];

    /**
     * @var array<int, array<int, int>>
     */
    private array $tables = [];

    public int $entryCalls = 0;

    /**
     * @param  array<int, EntryData>  $entries
     * @param  array<int, int>  $tenthsByRank
     */
    public function add(EventData $event, array $entries, array $tenthsByRank): void
    {
        $this->events[$event->id] = $event;
        $this->entries[$event->id] = $entries;
        $this->tables[$event->id] = $tenthsByRank;
    }

    public function lock(int $eventId, ?CarbonImmutable $lockedAt): void
    {
        $event = $this->events[$eventId];

        $this->events[$eventId] = new EventData(
            id: $event->id,
            editionId: $event->editionId,
            categoryId: $event->categoryId,
            categoryName: $event->categoryName,
            name: $event->name,
            scoringFormat: $event->scoringFormat,
            isScored: $event->isScored,
            isJudged: $event->isJudged,
            tiePolicy: $event->tiePolicy,
            forfeitPolicy: $event->forfeitPolicy,
            roundRule: $event->roundRule,
            releaseDelayOverride: $event->releaseDelayOverride,
            officialVersionId: $event->officialVersionId,
            lockedAt: $lockedAt,
            editionIsRehearsal: $event->editionIsRehearsal,
        );
    }

    public function find(int $eventId): ?EventData
    {
        return $this->events[$eventId] ?? null;
    }

    public function forEdition(int $editionId): array
    {
        return array_values(array_filter(
            $this->events,
            static fn (EventData $event): bool => $event->editionId === $editionId,
        ));
    }

    public function forCurrentEdition(): array
    {
        return [];
    }

    public function allIdsForEdition(int $editionId): array
    {
        return array_keys($this->events);
    }

    public function search(string $term, int $limit = 25): array
    {
        return [];
    }

    public function entries(int $eventId): array
    {
        $this->entryCalls++;

        return $this->entries[$eventId] ?? [];
    }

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
        return new PointsTableData($eventId, $this->tables[$eventId] ?? []);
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
