<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Queries;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Events\Models\Event;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentEditionScoringFacts implements EditionScoringFacts
{
    public function __construct(private CategoryList $categories) {}

    public function categories(): array
    {
        $names = [];

        foreach ($this->categories->all() as $category) {
            $names[$category->id] = $category->name;
        }

        return $names;
    }

    public function categoryExists(int $categoryId): bool
    {
        return $this->categories->exists($categoryId);
    }

    public function scoredCategoryIds(int $editionId): array
    {
        return array_values(Event::query()
            ->where('edition_id', $editionId)
            ->where('is_scored', true)
            ->whereNull('parent_event_id')
            ->distinct()
            ->orderBy('category_id')
            ->pluck('category_id')
            ->map(static fn (mixed $categoryId): int => is_numeric($categoryId) ? (int) $categoryId : 0)
            ->all());
    }

    public function hasApprovedResult(int $editionId): bool
    {
        return Event::withTrashed()
            ->where('edition_id', $editionId)
            ->where(static fn (Builder $query): Builder => $query->whereNotNull('official_version_id')->orWhereNotNull('locked_at'))
            ->exists();
    }
}
