<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\VolunteerAssignment;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;

final readonly class EventsAccess
{
    public function data(Actor|ActorData $actor): ActorData
    {
        return $actor instanceof Actor ? $actor->toActorData() : $actor;
    }

    public function isStaff(ActorData $actor): bool
    {
        return $actor->hasRole(Role::JpgAdmin, Role::SsgOfficer, Role::CoaMember, Role::TvpStaff);
    }

    public function canManage(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer, Role::JpgAdmin);
    }

    public function isSsgOfficer(ActorData $actor): bool
    {
        return $actor->hasRole(Role::SsgOfficer);
    }

    public function isCoaOrSystem(ActorData $actor): bool
    {
        return $actor->hasRole(Role::CoaMember) || $actor->kind === ActorKind::System;
    }

    public function isAssignedVolunteer(ActorData $actor, int $eventId): bool
    {
        if (! $actor->hasRole(Role::Volunteer) || $actor->id === null) {
            return false;
        }

        return VolunteerAssignment::query()
            ->where('event_id', $eventId)
            ->where('user_id', $actor->id)
            ->exists();
    }
}
