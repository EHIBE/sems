<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

final readonly class UpdateVolunteerData
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $username,
        public ?int $departmentId,
    ) {}
}
