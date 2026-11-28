<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\RoundData;

interface RoundCatalog
{
    public function find(int $roundId): ?RoundData;

    /**
     * @param  list<int>  $roundIds
     * @return array<int, RoundData> The rounds found, keyed by id
     */
    public function findMany(array $roundIds): array;

    /**
     * @return array<int, RoundData>
     */
    public function forEvent(int $eventId): array;

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, array<int, RoundData>> The rounds of each event in sequence order, keyed by event id. Events with no round are absent
     */
    public function forEvents(array $eventIds): array;

    public function belongsToEvent(int $roundId, int $eventId): bool;
}
