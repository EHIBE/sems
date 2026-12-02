<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class EnterSegmentScoresData
{
    public const int MAXIMUM_SCORE_THOUSANDTHS = 100000;

    /**
     * @param  array<int, int>  $scoresThousandths  Segment entry id to its score on 0 to 100 in thousandths
     * @param  string  $photo  The raw bytes of the tally sheet photo
     */
    public function __construct(
        public int $segmentId,
        public array $scoresThousandths,
        public string $photo,
    ) {}
}
