<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class SettleLeagueTieData
{
    public const int MAX_REASON_LENGTH = 500;

    public function __construct(
        public int $eventId,
        public int $firstEntryId,
        public int $secondEntryId,
        public string $reason,
    ) {}
}
