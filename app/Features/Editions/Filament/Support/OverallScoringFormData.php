<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Support;

use App\Features\Editions\DTOs\CategoryWeightInput;
use App\Features\Editions\DTOs\SaveOverallScoringData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Exceptions\InvalidOverallScoringException;
use App\Features\Editions\Support\WeightFormat;

final class OverallScoringFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     */
    public static function input(int $editionId, array $state): SaveOverallScoringData
    {
        $rawMethod = $state['method'] ?? null;
        $method = is_string($rawMethod) ? OverallScoringMethod::tryFrom($rawMethod) : null;
        $method ??= $rawMethod instanceof OverallScoringMethod ? $rawMethod : OverallScoringMethod::Accumulated;

        if (! $method->isPercentage()) {
            return new SaveOverallScoringData($editionId, $method, []);
        }

        $items = $state['weights'] ?? [];
        $weights = [];

        foreach (is_array($items) ? array_values($items) : [] as $index => $item) {
            $weights[] = self::weight($index + 1, is_array($item) ? $item : []);
        }

        return new SaveOverallScoringData($editionId, $method, $weights);
    }

    /**
     * @param  array<array-key, mixed>  $item
     */
    private static function weight(int $position, array $item): CategoryWeightInput
    {
        $categoryId = self::identifier($item['category_id'] ?? null);

        if ($categoryId === null) {
            throw InvalidOverallScoringException::missingCategory($position);
        }

        $hundredths = WeightFormat::parse($item['weight'] ?? null);

        if ($hundredths === null) {
            throw InvalidOverallScoringException::invalidWeight($position);
        }

        return new CategoryWeightInput($categoryId, $hundredths);
    }

    private static function identifier(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }
}
