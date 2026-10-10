<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeRoundSummaryData
{
    public function __construct(
        public int $id,
        public string $name,
        public int $sequence,
        public bool $isLocked,
    ) {}
}
