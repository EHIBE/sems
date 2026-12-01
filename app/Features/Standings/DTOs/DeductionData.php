<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class DeductionData
{
    public const int MINIMUM_REASON_LENGTH = 10;

    public const int MAXIMUM_REASON_LENGTH = 500;

    public const int MINIMUM_NOTE_LENGTH = 20;

    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $teamId,
        public int $pointsTenths,
        public string $reason,
        public ?int $deductionReportId = null,
    ) {}
}
