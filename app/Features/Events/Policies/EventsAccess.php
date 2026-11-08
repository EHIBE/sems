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
        return $actor->hasRole(Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication);
    }

    public function canManage(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer, Role::Admin);
    }

    public function isOrganizer(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Organizer);
    }

    public function isTabulatorOrSystem(ActorData $actor): bool
    {
        return $actor->hasRole(Role::Tabulator) || $actor->kind === ActorKind::System;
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
