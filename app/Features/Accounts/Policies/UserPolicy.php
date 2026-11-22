<?php

declare(strict_types=1);

namespace App\Features\Accounts\Policies;

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Auth\Access\Response;

final class UserPolicy
{
    private const array IMPERSONABLE_ROLES = [Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication];

    public function viewAny(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::Admin, Role::Organizer, Role::Tabulator);
    }

    public function viewAnyStaff(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::Admin);
    }

    public function viewAnyVolunteer(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::Admin, Role::Tabulator);
    }

    public function view(User|ActorData $actor, User $target): bool
    {
        $data = $this->data($actor);

        if ($this->manages($data, $target)) {
            return true;
        }

        return $target->role === Role::Volunteer && $this->isSelf($data, $target);
    }

    public function create(): bool
    {
        return false;
    }

    public function createStaff(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->hasRole(Role::Admin) || $data->kind === ActorKind::System;
    }

    public function grantSuperAdmin(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->hasRole(Role::SuperAdmin) || $data->kind === ActorKind::System;
    }

    public function createVolunteer(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->hasRole(Role::Admin, Role::Tabulator) || $data->kind === ActorKind::System;
    }

    public function update(User|ActorData $actor, User $target): bool
    {
        return $this->manages($this->data($actor), $target);
    }

    public function deactivate(User|ActorData $actor, User $target): bool
    {
        return $this->manages($this->data($actor), $target);
    }

    public function reactivate(User|ActorData $actor, User $target): bool
    {
        return $this->manages($this->data($actor), $target);
    }

    public function resetPassword(User|ActorData $actor, User $target): bool
    {
        return $this->manages($this->data($actor), $target);
    }

    public function changePassword(User|ActorData $actor, User $target): bool
    {
        return $this->isSelf($this->data($actor), $target);
    }

    public function impersonateAny(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->kind === ActorKind::User && $data->role === Role::SuperAdmin;
    }

    public function impersonate(User|ActorData $actor, User $target): Response
    {
        $data = $this->data($actor);

        if (! $this->impersonateAny($data)) {
            return Response::deny('Only a super administrator can view SEMS as another account.');
        }

        if ($this->isSelf($data, $target)) {
            return Response::deny('This is your own account.');
        }

        if (! in_array($target->role, self::IMPERSONABLE_ROLES, true)) {
            return Response::deny($target->role === Role::SuperAdmin
                ? 'A super administrator account cannot be viewed as.'
                : 'Volunteer accounts sign in to the volunteer app, not a panel.');
        }

        if ($target->trashed() || ! $target->active) {
            return Response::deny('This account is not active.');
        }

        if ($target->must_change_password) {
            return Response::deny('This account must change its password before it can be viewed as.');
        }

        return Response::allow();
    }

    public function delete(): bool
    {
        return false;
    }

    public function deleteAny(): bool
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

    public function restore(): bool
    {
        return false;
    }

    public function restoreAny(): bool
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

    private function data(User|ActorData $actor): ActorData
    {
        return $actor instanceof User ? $actor->toActorData() : $actor;
    }

    private function manages(ActorData $actor, User $target): bool
    {
        if ($target->role === Role::SuperAdmin) {
            return $actor->hasRole(Role::SuperAdmin);
        }

        if ($target->role->isStaff()) {
            return $actor->hasRole(Role::Admin);
        }

        return $actor->hasRole(Role::Admin, Role::Tabulator);
    }

    private function isSelf(ActorData $actor, User $target): bool
    {
        return $actor->kind === ActorKind::User && $actor->id === $target->id;
    }
}
