<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class VolunteerInputData
{
    public function __construct(
        public int $userId,
        public bool $isPrimary = false,
    ) {}
}
