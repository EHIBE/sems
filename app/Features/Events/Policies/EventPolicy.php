<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Features\Events\Models\Event;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

final class EventPolicy extends EventsPolicy
{
    public function view(Actor|ActorData $actor, ?Event $event = null): bool
    {
        $data = $this->access->data($actor);

        if ($this->access->isStaff($data)) {
            return true;
        }

        return $event instanceof Event && $this->access->isAssignedVolunteer($data, $event->id);
    }

    public function setOfficialVersion(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulatorOrSystem($this->access->data($actor));
    }

    public function markLocked(Actor|ActorData $actor): bool
    {
        return $this->access->isTabulatorOrSystem($this->access->data($actor));
    }
}
