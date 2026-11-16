<?php

declare(strict_types=1);

namespace App\Features\Directory\Contracts;

use App\Features\Directory\DTOs\TeamData;

interface TeamList
{
    /**
     * @return array<int, TeamData>
     */
    public function all(): array;

    public function find(int $id): ?TeamData;

    public function exists(int $id): bool;
}
