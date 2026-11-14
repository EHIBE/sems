<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class TabulatedEntry
{
    public function __construct(
        public int $entryId,
        public int $numerator,
        public int $totalThousandths,
        public int $rank,
        public bool $isTied,
        public ?int $rankSum = null,
    ) {}
}
