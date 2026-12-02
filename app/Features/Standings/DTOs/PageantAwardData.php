<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class PageantAwardData
{
    /**
     * @param  list<int>  $pointsByPlace  The points of each place in tenths, the first place first
     * @param  array<int, int>  $segmentWeights  Segment event id to its weight in hundredths
     * @param  array<int, int>  $placedTeams  Place to the team that holds it now
     */
    public function __construct(
        public int $id,
        public string $title,
        public array $pointsByPlace,
        public array $segmentWeights,
        public array $placedTeams,
    ) {}
}
