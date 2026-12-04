<?php

declare(strict_types=1);

namespace App\Features\Coverage\DTOs;

final readonly class CoverageChangeData
{
    /**
     * @param  list<int>  $roundIds
     * @param  list<int>  $staffIds
     */
    public function __construct(
        public array $roundIds,
        public array $staffIds,
    ) {}

    /**
     * @param  array<array-key, mixed>  $roundIds
     * @param  array<array-key, mixed>  $staffIds
     */
    public static function fromForm(array $roundIds, array $staffIds): self
    {
        return new self(self::ids($roundIds), self::ids($staffIds));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<int>
     */
    private static function ids(array $values): array
    {
        $ids = [];

        foreach ($values as $value) {
            if (is_numeric($value)) {
                $ids[(int) $value] = (int) $value;
            }
        }

        return array_values($ids);
    }
}
