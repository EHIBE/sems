<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Support;

use App\Features\Standings\DTOs\TieDecisionData;

final class TieDecisionFormData
{
    /**
     * @param  array<string, mixed>  $state
     */
    public static function from(int $editionId, array $state): TieDecisionData
    {
        $reason = $state['reason'] ?? null;

        return new TieDecisionData(
            editionId: $editionId,
            departmentIds: self::integers($state['group'] ?? null),
            decidedOrder: self::orderedIntegers($state['order'] ?? null),
            reason: is_string($reason) ? $reason : '',
        );
    }

    /**
     * @return list<int>
     */
    public static function integers(mixed $value): array
    {
        $items = match (true) {
            is_string($value) => explode(',', $value),
            is_array($value) => $value,
            default => [],
        };

        $integers = [];

        foreach ($items as $item) {
            if (is_int($item)) {
                $integers[] = $item;
            } elseif (is_string($item) && ctype_digit($item)) {
                $integers[] = (int) $item;
            }
        }

        return $integers;
    }

    /**
     * @return list<int>
     */
    private static function orderedIntegers(mixed $order): array
    {
        if (! is_array($order)) {
            return [];
        }

        $departmentIds = [];

        foreach ($order as $item) {
            $departmentIds[] = is_array($item) ? ($item['department_id'] ?? null) : $item;
        }

        return self::integers($departmentIds);
    }
}
