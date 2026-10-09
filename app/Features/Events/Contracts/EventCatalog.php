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
     * @return array<int, SessionData>
     */
    public function sessions(int $eventId): array;

    public function pointsTable(int $eventId): PointsTableData;
}
