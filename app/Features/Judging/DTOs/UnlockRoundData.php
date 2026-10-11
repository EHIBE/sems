<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class UnlockRoundData
{
    public function __construct(
        public int $assignmentId,
        public int $roundId,
        public string $reason,
    ) {}
}
