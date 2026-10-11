<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

final readonly class JudgeSheetData
{
    /**
     * @param  list<string>  $lines  One line per entry: the entry and the score of each criterion
     */
    public function __construct(
        public int $assignmentId,
        public string $handle,
        public bool $isLocked,
        public string $statusText,
        public array $lines,
    ) {}
}
