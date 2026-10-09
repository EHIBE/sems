<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\EventSession;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final class EventSessionPolicy extends EventsPolicy
{
    public function view(Actor|ActorData $actor, ?EventSession $session = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        return $session instanceof EventSession && $this->access->isAssignedVolunteer($data, $session->event_id);
    }
}
