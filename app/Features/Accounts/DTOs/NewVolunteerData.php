<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

final readonly class NewVolunteerData
{
    public function __construct(
        public string $name,
        public string $username,
        public ?int $teamId = null,
        public ?string $email = null,
    ) {}
}
