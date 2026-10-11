<?php

declare(strict_types=1);

namespace App\Features\Directory\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\DTOs\CategoryData;
use App\Features\Directory\Models\Category;

final readonly class EloquentCategoryList implements CategoryList
{
    private const array COLUMNS = ['id', 'slug', 'name', 'color_token', 'sort'];

    public function all(): array
    {
        return Category::query()
            ->orderBy('sort')
            ->orderBy('name')
            ->orderBy('id')
            ->get(self::COLUMNS)
            ->map(fn (Category $category): CategoryData => $category->toData())
            ->all();
    }

    public function find(int $id): ?CategoryData
    {
        return Category::query()->find($id, self::COLUMNS)?->toData();
    }

    public function exists(int $id): bool
    {
        return Category::query()->whereKey($id)->exists();
    }
}
