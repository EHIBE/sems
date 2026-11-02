<?php

declare(strict_types=1);

namespace App\Features\Editions\Support;

use App\Features\Editions\Contracts\EditionScoringFacts;
use App\Features\Editions\DTOs\SaveOverallScoringData;
use App\Features\Editions\Exceptions\InvalidOverallScoringException;

final readonly class OverallScoringValidator
{
    public function __construct(private EditionScoringFacts $facts) {}

    public function validate(SaveOverallScoringData $input): void
    {
        $weights = array_values($input->weights);

        if (! $input->method->isPercentage()) {
            if ($weights !== []) {
                throw InvalidOverallScoringException::weightsWithAccumulatedPoints();
            }

            return;
        }

        $total = 0;
        $seen = [];

        foreach ($weights as $index => $weight) {
            $position = $index + 1;

            if ($weight->weightHundredths < WeightFormat::MIN_HUNDREDTHS || $weight->weightHundredths > WeightFormat::TOTAL_HUNDREDTHS) {
                throw InvalidOverallScoringException::invalidWeight($position);
            }

            if (isset($seen[$weight->categoryId])) {
                throw InvalidOverallScoringException::duplicateCategory($position, $weight->categoryId);
            }

            if (! $this->facts->categoryExists($weight->categoryId)) {
                throw InvalidOverallScoringException::unknownCategory($position, $weight->categoryId);
            }

            $seen[$weight->categoryId] = true;
            $total += $weight->weightHundredths;
        }

        if ($total !== WeightFormat::TOTAL_HUNDREDTHS) {
            throw InvalidOverallScoringException::totalNotHundred($total);
        }

        $unweighted = array_values(array_filter(
            $this->facts->scoredCategoryIds($input->editionId),
            static fn (int $categoryId): bool => ! isset($seen[$categoryId]),
        ));

        if ($unweighted !== []) {
            throw InvalidOverallScoringException::scoredCategoriesWithoutWeight($unweighted);
        }
    }
}
