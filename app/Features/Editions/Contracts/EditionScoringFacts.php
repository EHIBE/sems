<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

interface EditionScoringFacts
{
    /**
     * @return array<int, string> Category names keyed by category id
     */
    public function categories(): array;

    public function categoryExists(int $categoryId): bool;

    /**
     * @return list<int> Ids of the categories that hold at least one scored event of the edition
     */
    public function scoredCategoryIds(int $editionId): array;

    public function hasApprovedResult(int $editionId): bool;
}
