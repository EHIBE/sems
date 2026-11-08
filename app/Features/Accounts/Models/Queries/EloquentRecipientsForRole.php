<?php

declare(strict_types=1);

namespace App\Features\Accounts\Models\Queries;

use App\Features\Accounts\Contracts\RecipientsForRole;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;

final class EloquentRecipientsForRole implements RecipientsForRole
{
    /**
     * @return array<int, int>
     */
    public function userIds(Role $role): array
    {
        return User::query()
            ->whereIn('role', $role === Role::Admin ? [Role::Admin, Role::SuperAdmin] : [$role])
            ->where('active', true)
            ->orderBy('id')
            ->get(['id'])
            ->map(static fn (User $user): int => $user->id)
            ->all();
    }
}
