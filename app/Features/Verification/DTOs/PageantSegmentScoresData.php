<?php

declare(strict_types=1);

namespace App\Features\Verification\DTOs;

final readonly class PageantSegmentScoresData
{
    private const int WEIGHT_SCALE = 10000;

    /**
     * @param  array<int, int>  $scoresThousandths  Pageant entry id to the segment score on 0 to 100 in thousandths after segment deductions, 0 for an entry that did not compete
     * @param  array<int, int>  $rawScoresThousandths  Pageant entry id to the segment score before segment deductions, only for entries with a deduction
     */
    public function __construct(
        public int $segmentEventId,
        public int $weightHundredths,
        public array $scoresThousandths,
        public array $rawScoresThousandths = [],
        public ?int $cutSize = null,
    ) {}

    public function rawThousandths(int $entryId): int
    {
        return $this->rawScoresThousandths[$entryId] ?? $this->scoresThousandths[$entryId] ?? 0;
    }

    public function scoreThousandths(int $entryId): int
    {
        return $this->scoresThousandths[$entryId] ?? 0;
    }

    public function pointsHundredthsTimesThousandths(int $entryId): int
    {
        return $this->weightHundredths * max(0, $this->scoresThousandths[$entryId] ?? 0);
    }

    public function contributionThousandths(int $entryId): int
    {
        return self::rounded($this->pointsHundredthsTimesThousandths($entryId));
    }

    /**
     * @param  list<self>  $stage
     * @return int The weighted score of the entry over the segments of the stage alone, out of 100 in thousandths, rounded half up
     */
    public static function stageTotal(array $stage, int $entryId): int
    {
        $weights = array_sum(array_map(static fn (self $segment): int => $segment->weightHundredths, $stage));

        if ($weights < 1) {
            return 0;
        }

        $numerator = array_sum(array_map(static fn (self $segment): int => $segment->pointsHundredthsTimesThousandths($entryId), $stage));

        return intdiv(2 * $numerator + $weights, 2 * $weights);
    }

    public static function rounded(int $hundredthsTimesThousandths): int
    {
        return intdiv($hundredthsTimesThousandths + intdiv(self::WEIGHT_SCALE, 2), self::WEIGHT_SCALE);
    }
}
