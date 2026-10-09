<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Models\Round;

final readonly class EloquentRoundCatalog implements RoundCatalog
{
    private const array COLUMNS = ['id', 'event_id', 'name', 'sequence', 'kind', 'official_version_id', 'entry_order'];

    public function find(int $roundId): ?RoundData
    {
        return Round::query()->find($roundId, self::COLUMNS)?->toData();
    }

    public function forEvent(int $eventId): array
    {
        return Round::query()
            ->where('event_id', $eventId)
            ->orderBy('sequence')
            ->get(self::COLUMNS)
            ->map(fn (Round $round): RoundData => $round->toData())
            ->all();
    }

    public function belongsToEvent(int $roundId, int $eventId): bool
    {
        return Round::query()
            ->whereKey($roundId)
            ->where('event_id', $eventId)
            ->exists();
    }
}
