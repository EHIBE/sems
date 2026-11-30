<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class CopyJudgesData
{
    /**
     * @param  list<int>  $judgeIds
     * @param  list<int>  $segmentIds
     */
    public function __construct(
        public int $pageantId,
        public array $judgeIds,
        public array $segmentIds,
    ) {}

    /**
     * @param  array<array-key, mixed>  $judgeIds
     * @param  array<array-key, mixed>  $segmentIds
     */
    public static function fromForm(int $pageantId, array $judgeIds, array $segmentIds): self
    {
        return new self($pageantId, self::ids($judgeIds), self::ids($segmentIds));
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
