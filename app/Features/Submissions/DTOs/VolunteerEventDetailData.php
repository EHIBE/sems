<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Events\DTOs\VolunteerEventData;

final readonly class VolunteerEventDetailData
{
    /**
     * @param  array<int, VolunteerLatestData>  $latest
     */
    public function __construct(
        public VolunteerEventData $event,
        public array $latest,
    ) {}
}
