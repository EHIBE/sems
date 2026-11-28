<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;

final class RecordingRoundCatalog implements RoundCatalog
{
    /**
     * @var list<int>
     */
    public array $askedForEvents = [];

    public function __construct(private readonly RoundCatalog $inner) {}

    public function find(int $roundId): ?RoundData
    {
        return $this->inner->find($roundId);
    }

    public function findMany(array $roundIds): array
    {
        return $this->inner->findMany($roundIds);
    }

    public function forEvent(int $eventId): array
    {
        $this->askedForEvents[] = $eventId;

        return $this->inner->forEvent($eventId);
    }

    public function forEvents(array $eventIds): array
    {
        array_push($this->askedForEvents, ...array_values($eventIds));

        return $this->inner->forEvents($eventIds);
    }

    public function belongsToEvent(int $roundId, int $eventId): bool
    {
        return $this->inner->belongsToEvent($roundId, $eventId);
    }
}
