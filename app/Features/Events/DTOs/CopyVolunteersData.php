<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class CopyVolunteersData
{
    /**
     * @param  list<int>  $userIds
     * @param  list<int>  $segmentIds
     */
    public function __construct(
        public int $pageantId,
        public array $userIds,
        public array $segmentIds,
    ) {}

    /**
     * @param  array<array-key, mixed>  $userIds
     * @param  array<array-key, mixed>  $segmentIds
     */
    public static function fromForm(int $pageantId, array $userIds, array $segmentIds): self
    {
        return new self($pageantId, self::ids($userIds), self::ids($segmentIds));
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return list<int>
     */
    private static function ids(array $values): array
    {
        $ids = [];

        foreach ($values as $value) {
            if (is_int($value) || (is_string($value) && ctype_digit($value))) {
                $ids[(int) $value] = (int) $value;
            }
        }

        return array_values($ids);
    }
}
