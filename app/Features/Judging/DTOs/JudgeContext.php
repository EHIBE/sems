<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeContext
{
    public function __construct(
        public int $judgeId,
        public int $eventId,
    ) {}
}
