<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\EventEntry;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final class EventEntryPolicy extends EventsPolicy
{
    public function view(Actor|ActorData $actor, ?EventEntry $entry = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        return $entry instanceof EventEntry && $this->access->isAssignedVolunteer($data, $entry->event_id);
    }
}
