<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\ForfeitReportStatus;
use Carbon\CarbonImmutable;

final readonly class ForfeitReportData
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $eventEntryId,
        public int $reportedBy,
        public string $reason,
        public ForfeitReportStatus $status,
        public ?CarbonImmutable $createdAt,
    ) {}
}
