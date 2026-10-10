<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Judging\Enums\UnlockRequestStatus;
use Carbon\CarbonImmutable;

final readonly class UnlockRequestRow
{
    public function __construct(
        public int $id,
        public CarbonImmutable $requestedAt,
        public int $eventId,
        public string $eventName,
        public int $roundId,
        public string $roundName,
        public int $assignmentId,
        public string $judgeHandle,
        public string $requestedBy,
        public string $reason,
        public UnlockRequestStatus $status,
        public ?string $answeredBy,
        public ?CarbonImmutable $answeredAt,
        public ?string $answerReason,
    ) {}
}
