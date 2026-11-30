<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class PageantSegmentScoresData
{
    /**
     * @param  array<int, int>  $scoresThousandths  Pageant entry id to the segment score on 0 to 100 in thousandths, 0 for an entry that did not compete
     */
    public function __construct(
        public int $segmentEventId,
        public int $weightHundredths,
        public array $scoresThousandths,
    ) {}
}
