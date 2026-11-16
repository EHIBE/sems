<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Queries;

use App\Features\Directory\Contracts\TeamList;
use App\Features\Directory\DTOs\TeamData;
use App\Features\Directory\Models\Team;

final readonly class EloquentTeamList implements TeamList
{
    private const array COLUMNS = ['id', 'code', 'name', 'squad_name', 'color_fill', 'color_text', 'color_outline', 'logo_path'];

    public function all(): array
    {
        return Team::query()
            ->orderBy('code')
            ->get(self::COLUMNS)
            ->map(fn (Team $team): TeamData => $team->toData())
            ->all();
    }

    public function find(int $id): ?TeamData
    {
        return Team::query()->find($id, self::COLUMNS)?->toData();
    }

    public function exists(int $id): bool
    {
        return Team::query()->whereKey($id)->exists();
    }
}
