<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

final readonly class VolunteerData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $username,
        public ?int $departmentId,
        public bool $active,
    ) {}
}
