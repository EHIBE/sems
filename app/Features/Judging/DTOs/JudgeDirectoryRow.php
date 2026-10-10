<?php

declare(strict_types=1);

namespace App\Features\Judging\DTOs;

use Carbon\CarbonImmutable;

final readonly class JudgeDirectoryRow
{
    public function __construct(
        public int $assignmentId,
        public int $judgeId,
        public string $handle,
        public string $name,
        public ?string $affiliation,
        public int $eventId,
        public string $eventName,
        public CarbonImmutable $pinIssuedAt,
        public bool $isActive,
        public int $failedAttempts,
        public ?CarbonImmutable $lockedUntil,
        public bool $isLockedOut,
    ) {}

    public function hasLockoutState(): bool
    {
        return $this->failedAttempts > 0 || $this->lockedUntil instanceof CarbonImmutable;
    }
}
