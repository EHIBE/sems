<?php

declare(strict_types=1);

namespace App\Features\Verification\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class VerificationAccess
{
    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function isTabulator(ActorData $actor): bool
    {
        return $actor->id !== null && $actor->hasRole(Role::Tabulator);
    }

    public function isSystem(ActorData $actor): bool
    {
        return $actor->kind === ActorKind::System;
    }

    public function canViewDecisions(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }
}
