<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class AssignedVolunteerData
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $username,
        public bool $isPrimary,
        public ?int $roundId = null,
    ) {}
}
