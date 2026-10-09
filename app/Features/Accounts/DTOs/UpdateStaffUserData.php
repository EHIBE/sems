<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use App\Shared\Authorization\Role;

final readonly class UpdateStaffUserData
{
    public function __construct(
        public int $userId,
        public string $name,
        public string $email,
        public Role $role,
    ) {}
}
