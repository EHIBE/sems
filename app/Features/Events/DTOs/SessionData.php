<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class SessionData
{
    public function __construct(
        public int $id,
        public int $eventId,
        public ?int $venueId,
        public ?string $venueName,
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $label,
        public ?string $dayNumber,
    ) {}
}
