<?php

declare(strict_types=1);

namespace App\Features\Directory\Contracts;

use App\Features\Directory\DTOs\VenueData;

interface VenueList
{
    /**
     * @return array<int, VenueData>
     */
    public function all(): array;

    public function find(int $id): ?VenueData;

    public function exists(int $id): bool;
}
