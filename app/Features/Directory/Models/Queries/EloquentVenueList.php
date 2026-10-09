<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Queries;

use App\Features\Directory\Contracts\VenueList;
use App\Features\Directory\DTOs\VenueData;
use App\Features\Directory\Models\Venue;

final readonly class EloquentVenueList implements VenueList
{
    private const array COLUMNS = ['id', 'name', 'notes'];

    public function all(): array
    {
        return Venue::query()
            ->orderBy('name')
            ->get(self::COLUMNS)
            ->map(fn (Venue $venue): VenueData => $venue->toData())
            ->all();
    }

    public function find(int $id): ?VenueData
    {
        return Venue::query()->find($id, self::COLUMNS)?->toData();
    }

    public function exists(int $id): bool
    {
        return Venue::query()->whereKey($id)->exists();
    }
}
