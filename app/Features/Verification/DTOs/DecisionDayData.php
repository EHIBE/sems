<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class DecisionDayData
{
    public function __construct(
        public string $label,
        public int $approvals,
        public int $rejections,
    ) {}
}
