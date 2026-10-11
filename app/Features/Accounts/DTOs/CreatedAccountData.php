<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

final readonly class CreatedAccountData
{
    public function __construct(
        public int $userId,
        public string $username,
        public string $initialPassword,
    ) {}
}
