<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\RoundData;

interface RoundCatalog
{
    public function find(int $roundId): ?RoundData;

    /**
     * @return array<int, RoundData>
     */
    public function forEvent(int $eventId): array;

    public function belongsToEvent(int $roundId, int $eventId): bool;
}
