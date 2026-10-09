<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

final class SeededRandom
{
    private const int MASK = 0x7FFFFFFF;

    private int $state;

    public function __construct(int $seed)
    {
        $this->state = $seed & self::MASK;

        for ($warmUp = 0; $warmUp < 4; $warmUp++) {
            $this->below(2);
        }
    }

    public function below(int $bound): int
    {
        $this->state = ($this->state * 1103515245 + 12345) & self::MASK;

        return ($this->state >> 8) % $bound;
    }

    public function between(int $min, int $max): int
    {
        return $min + $this->below($max - $min + 1);
    }

    public function chance(int $percent): bool
    {
        return $this->below(100) < $percent;
    }

    /**
     * @template TValue
     *
     * @param  array<int, TValue>  $items
     * @return list<TValue>
     */
    public function shuffled(array $items): array
    {
        for ($index = count($items) - 1; $index > 0; $index--) {
            $swap = $this->below($index + 1);
            [$items[$index], $items[$swap]] = [$items[$swap], $items[$index]];
        }

        return array_values($items);
    }
}
