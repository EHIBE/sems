<?php

declare(strict_types=1);

namespace App\Features\Directory\Contracts;

use App\Features\Directory\DTOs\CategoryData;

interface CategoryList
{
    /**
     * @return array<int, CategoryData>
     */
    public function all(): array;

    public function find(int $id): ?CategoryData;

    public function exists(int $id): bool;
}
