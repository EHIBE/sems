<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class PeriodTotalsData
{
    public function __construct(
        public ?string $problem,
        public int $firstTotal = 0,
        public int $secondTotal = 0,
        public ?int $winnerSide = null,
    ) {}

    public static function problem(string $message): self
    {
        return new self($message);
    }
}
