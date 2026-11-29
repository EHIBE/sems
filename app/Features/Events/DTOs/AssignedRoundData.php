<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class AssignedRoundData
{
    /**
     * @param  list<AssignedSideData>  $sides  The two sides of a match, side 1 first; empty for a ranked round
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public string $eventName,
        public string $name,
        public int $sequence,
        public bool $isMatch,
        public bool $isPrimary,
        public ?CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $dayNumber,
        public ?string $venueName,
        public ?int $officialVersionId,
        public array $sides,
    ) {}

    public function matchup(): ?string
    {
        if ($this->sides === []) {
            return null;
        }

        return implode(' vs ', array_map(static fn (AssignedSideData $side): string => $side->label, $this->sides));
    }
}
