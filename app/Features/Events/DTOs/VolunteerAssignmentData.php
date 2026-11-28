<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class VolunteerAssignmentData
{
    /**
     * @param  list<AssignedRoundData>  $rounds  The assigned rounds of the event in this bucket, by start time
     */
    public function __construct(
        public int $eventId,
        public string $eventName,
        public string $categoryName,
        public bool $isPrimary,
        public ?CarbonImmutable $nextStartsAt,
        public ?string $venueName,
        public bool $isLocked,
        public bool $editionIsRehearsal = false,
        public bool $isWholeEvent = true,
        public array $rounds = [],
        public ?string $days = null,
    ) {}
}
