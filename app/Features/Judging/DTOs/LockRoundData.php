<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class LockRoundData
{
    public function __construct(
        public JudgeContext $context,
        public int $roundId,
    ) {}
}
