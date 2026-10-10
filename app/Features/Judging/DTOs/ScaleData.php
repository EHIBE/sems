<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class ScaleData
{
    public function __construct(
        public int $minThousandths,
        public int $maxThousandths,
        public int $stepThousandths,
    ) {}

    public function contains(int $valueThousandths): bool
    {
        return $valueThousandths >= $this->minThousandths && $valueThousandths <= $this->maxThousandths;
    }

    public function isOnStep(int $valueThousandths): bool
    {
        return ($valueThousandths - $this->minThousandths) % $this->stepThousandths === 0;
    }
}
