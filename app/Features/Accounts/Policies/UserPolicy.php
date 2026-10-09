<?php

declare(strict_types=1);

namespace App\Features\Accounts\Policies;

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final class UserPolicy
{
    public function viewAny(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember);
    }

    public function viewAnyStaff(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin);
    }

    public function viewAnyVolunteer(User|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember);
    }

    public function view(User|ActorData $actor, User $target): bool
    {
        $data = $this->data($actor);

        if ($this->manages($data, $target)) {
            return true;
        }

        if ($target->role !== Role::Volunteer) {
            return false;
        }

        return $data->hasRole(Role::CoaMember) || $this->isSelf($data, $target);
    }

    public function create(): bool
    {
        return false;
    }

    public function createStaff(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->hasRole(Role::JpgAdmin) || $data->kind === ActorKind::System;
    }

    public function createVolunteer(User|ActorData $actor): bool
    {
        $data = $this->data($actor);

        return $data->hasRole(Role::JpgAdmin, Role::SsgOfficer) || $data->kind === ActorKind::System;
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
        if ($target->role->isStaff()) {
            return $actor->hasRole(Role::JpgAdmin);
        }

        return $actor->hasRole(Role::JpgAdmin, Role::SsgOfficer);
    }

    private function isSelf(ActorData $actor, User $target): bool
    {
        return $actor->kind === ActorKind::User && $actor->id === $target->id;
    }
}
