<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

use Carbon\CarbonImmutable;

final readonly class RescheduleSessionData
{
    public function __construct(
        public int $sessionId,
        public ?int $venueId,
        public CarbonImmutable $startsAt,
        public ?CarbonImmutable $endsAt,
        public ?string $reason = null,
    ) {}
}
