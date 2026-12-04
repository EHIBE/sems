<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class SegmentInputData
{
    public function __construct(
        public ?int $id,
        public string $label,
        public int $weightHundredths,
        public bool $isJudged = true,
        public ?int $cutSize = null,
    ) {}
}
