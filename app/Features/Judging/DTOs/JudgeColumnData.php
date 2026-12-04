<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeColumnData
{
    public function __construct(
        public int $assignmentId,
        public string $handle,
        public string $name,
        public ?string $affiliation,
        public bool $isLocked,
        public string $statusText,
    ) {}
}
