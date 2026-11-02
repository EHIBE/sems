<?php

declare(strict_types=1);

namespace App\Features\Editions\Exceptions;

use App\Features\Editions\Support\WeightFormat;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\QueryException;

final class InvalidOverallScoringException extends ProblemException
{
    public static function weightsWithAccumulatedPoints(): self
    {
        return new self('Accumulated points take no category weights.');
    }

    public static function invalidWeight(int $position): self
    {
        return new self(
            "Weight {$position} must be a number from 0.01 to 100.00 with at most two decimals.",
            ['position' => $position],
        );
    }

    public static function missingCategory(int $position): self
    {
        return new self("Weight {$position} needs a category.", ['position' => $position]);
    }

    public static function unknownCategory(int $position, int $categoryId): self
    {
        return new self(
            "Weight {$position} names a category that does not exist.",
            ['position' => $position, 'category_id' => $categoryId],
        );
    }

    public static function duplicateCategory(int $position, int $categoryId): self
    {
        return new self(
            "Weight {$position} repeats a category that already has a weight.",
            ['position' => $position, 'category_id' => $categoryId],
        );
    }

    public static function totalNotHundred(int $totalHundredths): self
    {
        $total = WeightFormat::toDecimal($totalHundredths);

        return new self(
            "Category weights total {$total} percent. They must total exactly 100.00.",
            ['total' => $total],
        );
    }

    /**
     * @param  list<int>  $categoryIds
     */
    public static function scoredCategoriesWithoutWeight(array $categoryIds): self
    {
        return new self(
            'Every category with a scored event needs a weight.',
            ['category_ids' => $categoryIds],
        );
    }

    public static function staleCategory(QueryException $previous): self
    {
        return new self(
            'A category in the list was removed while saving. Reload the page and try again.',
            [],
            $previous,
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::ValidationFailed;
    }
}
