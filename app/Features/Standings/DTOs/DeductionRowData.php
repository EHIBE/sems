<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

use Carbon\CarbonImmutable;

final readonly class DeductionRowData
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $teamId,
        public int $pointsTenths,
        public string $reason,
        public int $recordedBy,
        public ?CarbonImmutable $recordedAt,
    ) {}
}
