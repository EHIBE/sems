<?php

declare(strict_types=1);

namespace App\Features\Events\Policies;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;

abstract class EventsPolicy
{
    public function __construct(protected readonly EventsAccess $access) {}

    public function viewAny(Actor|ActorData $actor): bool
    {
        return $this->access->isStaff($this->access->data($actor));
    }

    public function create(Actor|ActorData $actor): bool
    {
        return $this->access->canManage($this->access->data($actor));
    }

    public function update(Actor|ActorData $actor): bool
    {
        return $this->access->canManage($this->access->data($actor));
    }

    public function delete(Actor|ActorData $actor): bool
    {
        return $this->access->isSsgOfficer($this->access->data($actor));
    }

    public function deleteAny(Actor|ActorData $actor): bool
    {
        return $this->access->isSsgOfficer($this->access->data($actor));
    }

    public function restore(Actor|ActorData $actor): bool
    {
        return false;
    }

    public function restoreAny(Actor|ActorData $actor): bool
    {
        return false;
    }

    public function forceDelete(Actor|ActorData $actor): bool
    {
        return false;
    }

    public function forceDeleteAny(Actor|ActorData $actor): bool
    {
        return false;
    }

    public function replicate(Actor|ActorData $actor): bool
    {
        return false;
    }

    public function reorder(Actor|ActorData $actor): bool
    {
        return false;
    }
}
