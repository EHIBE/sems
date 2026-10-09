<?php

declare(strict_types=1);

namespace App\Features\Directory\Contracts;

use App\Features\Directory\DTOs\DepartmentData;

interface DepartmentList
{
    /**
     * @return array<int, DepartmentData>
     */
    public function all(): array;

    public function find(int $id): ?DepartmentData;

    public function exists(int $id): bool;
}
