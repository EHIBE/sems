<?php

declare(strict_types=1);

namespace App\Features\Accounts\DTOs;

use App\Shared\Authorization\Role;

final readonly class NewStaffUserData
{
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public Role $role,
    ) {}
}
