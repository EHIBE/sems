<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Scoring\DTOs\RoundData;

final readonly class VolunteerEventDetailData
{
    /**
     * @param  array<int, VolunteerLatestData>  $latest
     * @param  array<int, RoundData>  $rounds
     */
    public function __construct(
        public VolunteerEventData $event,
        public array $latest,
        public array $rounds,
    ) {}
}
