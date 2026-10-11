<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Queries;

use App\Features\Directory\Contracts\DepartmentList;
use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Directory\Models\Department;

final readonly class EloquentDepartmentList implements DepartmentList
{
    private const array COLUMNS = ['id', 'code', 'name', 'team_name', 'color_fill', 'color_text', 'color_outline', 'logo_path'];

    public function all(): array
    {
        return Department::query()
            ->orderBy('code')
            ->get(self::COLUMNS)
            ->map(fn (Department $department): DepartmentData => $department->toData())
            ->all();
    }

    public function find(int $id): ?DepartmentData
    {
        return Department::query()->find($id, self::COLUMNS)?->toData();
    }

    public function exists(int $id): bool
    {
        return Department::query()->whereKey($id)->exists();
    }
}
