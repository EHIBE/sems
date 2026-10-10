<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class AnswerUnlockData
{
    public function __construct(
        public int $requestId,
        public bool $approve,
        public string $reason,
    ) {}
}
