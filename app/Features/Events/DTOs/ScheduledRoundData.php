<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class ScheduledRoundData
{
    /**
     * @param  list<MatchupSideData>  $sides  The two sides of a match, side 1 first; empty for a ranked round
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public string $name,
        public int $sequence,
        public bool $isMatch,
        public bool $isJudged,
        public ?int $venueId,
        public ?CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $dayNumber,
        public ?int $officialVersionId,
        public array $sides,
    ) {}

    public function isScheduled(): bool
    {
        return $this->startsAt instanceof CarbonImmutable;
    }
}
