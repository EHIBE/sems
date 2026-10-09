<?php

declare(strict_types=1);

namespace App\Features\Editions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final class EditionPolicy
{
    public const string MANAGE_ABILITY = 'editions.manage';

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff);
    }

    public function view(Actor|ActorData $actor): bool
    {
        return $this->viewAny($actor);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
    }

    public function createRehearsal(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
    }

    public function activate(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
    }

    public function close(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
    }

    public function resetRehearsal(Actor|ActorData $actor): bool
    {
        return $this->data($actor)->kind === ActorKind::System || $this->canManage($actor);
    }

    public function select(Actor|ActorData $actor): bool
    {
        return $this->canManage($actor);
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

    private function canManage(Actor|ActorData $actor): bool
    {
        return $this->data($actor)->hasRole(Role::JpgAdmin, Role::SsgOfficer);
    }

    private function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }
}
