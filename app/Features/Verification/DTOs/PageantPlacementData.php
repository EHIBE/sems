<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class PageantPlacementData
{
    /**
     * @param  array<int, int>  $contributionsThousandths  Segment event id to the weighted points the segment adds, in thousandths
     */
    public function __construct(
        public int $entryId,
        public int $totalThousandths,
        public int $rank,
        public array $contributionsThousandths,
    ) {}
}
