<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class VolunteerInputData
{
    /**
     * @param  int|null  $roundId  The round the volunteer covers; null for the whole event and its final ranking
     */
    public function __construct(
        public int $userId,
        public bool $isPrimary = false,
        public ?int $roundId = null,
    ) {}

    public function scopeKey(): string
    {
        return ($this->roundId ?? 0).':'.$this->userId;
    }
}
