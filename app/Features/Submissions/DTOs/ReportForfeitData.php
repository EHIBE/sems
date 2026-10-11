<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

final readonly class ReportForfeitData
{
    public function __construct(
        public int $eventId,
        public int $eventEntryId,
        public string $reason,
    ) {}
}
