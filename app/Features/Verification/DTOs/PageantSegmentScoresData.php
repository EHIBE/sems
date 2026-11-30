<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class PageantSegmentScoresData
{
    private const int WEIGHT_SCALE = 10000;

    /**
     * @param  array<int, int>  $scoresThousandths  Pageant entry id to the segment score on 0 to 100 in thousandths, 0 for an entry that did not compete
     */
    public function __construct(
        public int $segmentEventId,
        public int $weightHundredths,
        public array $scoresThousandths,
    ) {}

    public function pointsHundredthsTimesThousandths(int $entryId): int
    {
        return $this->weightHundredths * max(0, $this->scoresThousandths[$entryId] ?? 0);
    }

    public function contributionThousandths(int $entryId): int
    {
        return self::rounded($this->pointsHundredthsTimesThousandths($entryId));
    }

    public static function rounded(int $hundredthsTimesThousandths): int
    {
        return intdiv($hundredthsTimesThousandths + intdiv(self::WEIGHT_SCALE, 2), self::WEIGHT_SCALE);
    }
}
