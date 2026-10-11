<?php

declare(strict_types=1);

namespace App\Features\Scoring\Policies;

use App\Shared\Authorization\Actor;

final readonly class RoundPolicy
{
    public function __construct(private RoundAccess $access) {}

    public function viewAny(Actor $actor): bool
    {
        return $this->access->canRead($actor->toActorData());
    }

    public function view(Actor $actor): bool
    {
        return $this->access->canRead($actor->toActorData());
    }

    public function create(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function update(Actor $actor): bool
    {
        return $this->access->canManage($actor->toActorData());
    }

    public function delete(Actor $actor): bool
    {
        return $this->access->canDelete($actor->toActorData());
    }

    public function deleteAny(Actor $actor): bool
    {
        return $this->access->canDelete($actor->toActorData());
    }

    public function forceDelete(Actor $actor): bool
    {
        return $this->access->canDelete($actor->toActorData());
    }
}
