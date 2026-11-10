<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\DTOs\SessionData;

interface EventCatalog
{
    public function find(int $eventId): ?EventData;

    /**
     * @return array<int, EventData>
     */
    public function forEdition(int $editionId): array;

    /**
     * @return array<int, EventData> Events of the edition CurrentEdition::resolve() returns, ordered by name. Empty when there is none
     */
    public function forCurrentEdition(): array;

    /**
     * @return array<int, int> Ids of every event of the edition, soft-deleted ones included, for the rehearsal reset
     */
    public function allIdsForEdition(int $editionId): array;

    /**
     * @return array<int, string>
     */
    public function search(string $term, int $limit = 25): array;

    /**
     * @return array<int, EntryData>
     */
    public function entries(int $eventId): array;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, array<int, EntryData>> The entries of each event in the order entries() gives, keyed by event id. Events with no entry are absent
     */
    public function entriesForEvents(array $eventIds): array;

    /**
     * @return array<int, SessionData>
     */
    public function sessions(int $eventId): array;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, array<int, SessionData>> The sessions of each event in the order sessions() gives, keyed by event id. Events with no session are absent
     */
    public function sessionsForEvents(array $eventIds): array;

    public function pointsTable(int $eventId): PointsTableData;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, PointsTableData> The points table of each event, keyed by event id, empty for an event with no row
     */
    public function pointsTablesForEvents(array $eventIds): array;
}
