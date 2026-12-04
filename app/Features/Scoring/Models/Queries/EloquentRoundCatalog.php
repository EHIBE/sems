<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Queries;

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Models\Round;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class EloquentRoundCatalog implements RoundCatalog
{
    private const array COLUMNS = ['id', 'event_id', 'name', 'sequence', 'kind', 'official_version_id', 'entry_order', 'format', 'bracket', 'bracket_round', 'bracket_position', 'is_conditional', 'is_tiebreaker', 'weight', 'venue_id', 'starts_at', 'ends_at', 'day_number'];

    private const array SIDE_COLUMNS = ['id', 'round_id', 'side', 'event_entry_id', 'source_round_id', 'source_outcome'];

    public function find(int $roundId): ?RoundData
    {
        $round = Round::query()->find($roundId, self::COLUMNS);

        if (! $round instanceof Round) {
            return null;
        }

        return $this->withSides(new Collection([$round]))->first()?->toData();
    }

    public function findMany(array $roundIds): array
    {
        if ($roundIds === []) {
            return [];
        }

        $rounds = [];

        foreach ($this->withSides(Round::query()->whereKey(array_values(array_unique($roundIds)))->get(self::COLUMNS)) as $round) {
            $rounds[$round->id] = $round->toData();
        }

        return $rounds;
    }

    public function forEvent(int $eventId): array
    {
        return $this->forEvents([$eventId])[$eventId] ?? [];
    }

    public function forEvents(array $eventIds): array
    {
        if ($eventIds === []) {
            return [];
        }

        $rounds = [];

        $rows = $this->withSides(Round::query()
            ->whereIn('event_id', array_values(array_unique($eventIds)))
            ->orderBy('sequence')
            ->orderBy('id')
            ->get(self::COLUMNS));

        foreach ($rows as $round) {
            $rounds[$round->event_id][] = $round->toData();
        }

        return $rounds;
    }

    /**
     * @param  Collection<int, Round>  $rounds
     * @return Collection<int, Round>
     */
    private function withSides(Collection $rounds): Collection
    {
        $rounds->filter(static fn (Round $round): bool => $round->format === RoundFormat::Match)
            ->load(['sides' => static fn (HasMany $sides): HasMany => $sides->select(self::SIDE_COLUMNS)]);

        return $rounds;
    }

    public function belongsToEvent(int $roundId, int $eventId): bool
    {
        return Round::query()
            ->whereKey($roundId)
            ->where('event_id', $eventId)
            ->exists();
    }
}
