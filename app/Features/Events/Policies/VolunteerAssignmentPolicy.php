<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\VolunteerAssignment;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;

final class VolunteerAssignmentPolicy extends EventsPolicy
{
    public function view(Actor|ActorData $actor, ?VolunteerAssignment $assignment = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        return $assignment instanceof VolunteerAssignment
            && $data->id !== null
            && $assignment->user_id === $data->id
            && $data->hasRole(Role::Volunteer);
    }

    public function viewOwn(Actor|ActorData $actor): bool
    {
        return $this->access->data($actor)->hasRole(Role::Volunteer);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->isTabulator($actor);
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->isTabulator($actor);
    }

    public function delete(Actor|ActorData $actor): bool
    {
        return $this->isTabulator($actor);
    }

    public function deleteAny(Actor|ActorData $actor): bool
    {
        return $this->isTabulator($actor);
    }

    private function isTabulator(Actor|ActorData $actor): bool
    {
        return $this->access->data($actor)->hasRole(Role::Tabulator);
    }
}
