<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class AwardData
{
    public const int MINIMUM_TITLE_LENGTH = 3;

    public const int MAXIMUM_TITLE_LENGTH = 100;

    public const int MAXIMUM_POINTS_TENTHS = 100000;

    public const int MAXIMUM_PLACES = 5;

    public const int WEIGHT_TOTAL_HUNDREDTHS = 10000;

    /**
     * @param  int|null  $eventId  Null for an award of the whole edition, such as Best Float
     * @param  int  $pointsTenths  The points of the first place
     * @param  list<int>  $placePoints  The points of the second place onward, in tenths
     * @param  array<int, int>  $segmentWeights  Segment event id to its weight in hundredths, for a Best in award of a pageant
     */
    public function __construct(
        public int $editionId,
        public ?int $eventId,
        public string $title,
        public int $pointsTenths,
        public array $placePoints = [],
        public array $segmentWeights = [],
    ) {}
}
