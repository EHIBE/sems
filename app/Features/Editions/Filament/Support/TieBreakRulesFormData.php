<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Support;

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;

final class TieBreakRulesFormData
{
    /**
     * @param  array<array-key, mixed>  $state
     * @return array<int, TieBreakRuleData>
     */
    public static function rules(array $state): array
    {
        $rules = [new TieBreakRuleData(1, TieRuleType::TotalPoints)];
        $items = $state['rules'] ?? [];

        if (! is_array($items)) {
            return $rules;
        }

        foreach (array_values($items) as $index => $item) {
            $rules[] = self::rule($index + 2, $item);
        }

        return $rules;
    }

    private static function rule(int $position, mixed $item): TieBreakRuleData
    {
        $values = is_array($item) ? $item : [];
        $rawType = $values['type'] ?? null;
        $type = is_string($rawType) ? TieRuleType::tryFrom($rawType) : null;

        if (! $type instanceof TieRuleType) {
            throw InvalidTieBreakRulesException::missingType($position);
        }

        return new TieBreakRuleData(
            position: $position,
            type: $type,
            parameterEventId: $type->needsEvent() ? self::identifier($values['event_id'] ?? null) : null,
            parameterCategoryId: $type->needsCategory() ? self::identifier($values['category_id'] ?? null) : null,
        );
    }

    private static function identifier(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }
}
