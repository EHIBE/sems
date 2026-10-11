<?php

declare(strict_types=1);

namespace App\Features\Audit\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;

final class AuditLogEntryPolicy
{
    public function viewAny(Actor $user): bool
    {
        return $user->toActorData()->hasRole(Role::CoaMember, Role::JpgAdmin);
    }

    public function view(Actor $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(): bool
    {
        return false;
    }

    public function update(): bool
    {
        return false;
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
    {
        return false;
    }

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
    {
        return false;
    }

    public function forceDelete(): bool
    {
        return false;
    }

    public function forceDeleteAny(): bool
    {
        return false;
    }

    public function replicate(): bool
    {
        return false;
    }

    public function reorder(): bool
    {
        return false;
    }
}
