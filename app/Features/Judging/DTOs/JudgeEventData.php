<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeEventData
{
    /**
     * @param  list<JudgeRoundSummaryData>  $rounds  Judged rounds in sequence order
     */
    public function __construct(
        public int $eventId,
        public string $eventName,
        public array $rounds,
        public int $assignmentId,
    ) {}
}
