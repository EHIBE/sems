<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use App\Features\Events\DTOs\EventSpanData;
use Carbon\CarbonImmutable;

final readonly class DayPointsInput
{
    /**
     * @param  array<int, string>  $scoredEvents  Names of every event of the edition that counts toward the standings, keyed by event id
     * @param  array<int, EventSpanData>  $spans  Schedule span of each scheduled event, keyed by event id
     */
    public function __construct(
        public ?StandingsData $official,
        public ?StandingsData $projected,
        public array $scoredEvents,
        public array $spans,
        public ?string $requestedDay,
        public CarbonImmutable $now,
        public string $timezone,
    ) {}
}
