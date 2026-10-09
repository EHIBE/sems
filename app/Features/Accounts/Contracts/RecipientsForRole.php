<?php

declare(strict_types=1);

namespace App\Features\Accounts\Contracts;

use App\Shared\Authorization\Role;

interface RecipientsForRole
{
    /**
     * @return array<int, int>
     */
    public function userIds(Role $role): array;
}
