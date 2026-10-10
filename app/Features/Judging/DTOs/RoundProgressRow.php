<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Judging\Enums\JudgeMethod;

final readonly class RoundProgressRow
{
    public function __construct(
        public int $eventId,
        public string $eventName,
        public int $roundId,
        public string $roundName,
        public int $sequence,
        public int $setupId,
        public JudgeMethod $method,
        public bool $isConfigured,
        public int $activeJudges,
        public int $lockedJudges,
        public bool $hasScores,
        public bool $isTabulated,
    ) {}

    public function progressText(): string
    {
        return "{$this->lockedJudges} of {$this->activeJudges} judges locked";
    }

    public function statusText(): string
    {
        return match (true) {
            ! $this->isConfigured => 'Setup incomplete',
            $this->activeJudges === 0 => 'No judges assigned',
            $this->lockedJudges === $this->activeJudges && $this->isTabulated => 'Tabulated',
            $this->lockedJudges === $this->activeJudges && ! $this->method->isImplemented() => 'All locked, waiting for a method',
            $this->lockedJudges === $this->activeJudges => 'All locked, not tabulated',
            ! $this->hasScores => 'Not started',
            default => 'In progress',
        };
    }
}
