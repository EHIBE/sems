<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\PointsTableRow;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final class PointsTablePolicy extends EventsPolicy
{
    public function view(Actor|ActorData $actor, ?PointsTableRow $row = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        return $row instanceof PointsTableRow && $this->access->isAssignedVolunteer($data, $row->event_id);
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->isSsgOfficer($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->access->isSsgOfficer($this->access->data($actor));
    }
}
