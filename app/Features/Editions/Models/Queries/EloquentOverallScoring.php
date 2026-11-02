<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Queries;

use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\DTOs\OverallScoringData;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\EditionCategoryWeight;

final readonly class EloquentOverallScoring implements OverallScoring
{
    public function __construct(private EditionScoringFacts $facts) {}

    public function forEdition(int $editionId): OverallScoringData
    {
        $edition = Edition::query()->find($editionId, ['id', 'overall_scoring_method']);

        if (! $edition instanceof Edition || ! $edition->overall_scoring_method->isPercentage()) {
            return OverallScoringData::accumulated();
        }

        $names = $this->facts->categories();

        $weights = EditionCategoryWeight::query()
            ->where('edition_id', $editionId)
            ->orderBy('category_id')
            ->get(['id', 'category_id', 'weight'])
            ->map(static fn (EditionCategoryWeight $weight): CategoryWeightData => new CategoryWeightData(
                categoryId: $weight->category_id,
                categoryName: $names[$weight->category_id] ?? '',
                weightHundredths: $weight->hundredths(),
            ))
            ->all();

        return new OverallScoringData($edition->overall_scoring_method, $weights);
    }
}
