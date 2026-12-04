<?php

declare(strict_types=1);

namespace App\Features\Submissions\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class SubmissionsAccess
{
    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function isStaff(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    /**
     * SSG reads approved and locked results only (D216).
     */
    public function readsOnlyOfficial(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer) && ! $actor->hasRole(Role::Admin, Role::Tabulator, Role::Publication);
    }

    public function isVolunteer(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Volunteer) && $actor->id !== null;
    }

    public function isSystem(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }

    public function isTabulatorOrSystem(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator) || $this->isSystem($actor);
    }

    public function isVolunteerOrSystem(ActorData $actor): bool
    {
        return $this->isVolunteer($actor) || $this->isSystem($actor);
    }

    public function userId(ActorData $actor): ?int
    {
        return $actor->kind === ActorKind::User ? $actor->id : null;
    }
}
