<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class ScaleData
{
    public const int THOUSANDTHS_PER_HUNDREDTH = 10;

    public function __construct(
        public int $minThousandths,
        public int $maxThousandths,
        public int $stepThousandths,
        public bool $isScoredOutOfWeight = false,
    ) {}

    public function maximumFor(int $weightHundredths): int
    {
        return $this->isScoredOutOfWeight ? $weightHundredths * self::THOUSANDTHS_PER_HUNDREDTH : $this->maxThousandths;
    }

    public function contains(int $valueThousandths, int $weightHundredths): bool
    {
        return $valueThousandths >= $this->minThousandths && $valueThousandths <= $this->maximumFor($weightHundredths);
    }

    public function isOnStep(int $valueThousandths): bool
    {
        return ($valueThousandths - $this->minThousandths) % $this->stepThousandths === 0;
    }
}
