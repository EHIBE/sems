<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use SensitiveParameter;

final readonly class LoginVolunteerData
{
    public function __construct(
        public string $username,
        #[SensitiveParameter]
        public string $password,
    ) {}
}
