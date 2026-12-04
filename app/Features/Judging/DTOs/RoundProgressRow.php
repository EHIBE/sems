<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Enums\RoundStatus;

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
        public bool $isOfficial = false,
    ) {}

    public function progressText(): string
    {
        return "{$this->lockedJudges} of {$this->activeJudges} judges locked";
    }

    public function status(): RoundStatus
    {
        return match (true) {
            ! $this->isConfigured => RoundStatus::SetupIncomplete,
            $this->activeJudges === 0 => RoundStatus::NoJudges,
            $this->lockedJudges === $this->activeJudges && $this->isTabulated => RoundStatus::Tabulated,
            $this->lockedJudges === $this->activeJudges && ! $this->method->isImplemented() => RoundStatus::AllLockedWaitingForMethod,
            $this->lockedJudges === $this->activeJudges => RoundStatus::AllLockedNotTabulated,
            ! $this->hasScores => RoundStatus::NotStarted,
            default => RoundStatus::InProgress,
        };
    }

    public function statusText(): string
    {
        return $this->status()->getLabel();
    }

    public function isAwaitingTabulation(): bool
    {
        return $this->status() === RoundStatus::AllLockedNotTabulated;
    }
}
